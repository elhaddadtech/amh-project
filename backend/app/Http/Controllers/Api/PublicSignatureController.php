<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Demande;
use App\Models\HistoriqueDemande;
use App\Models\Validation;
use App\Services\DemandeRefusClientService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class PublicSignatureController extends Controller
{
    public function me(Request $request): JsonResponse
    {
        $this->ensureSignatureAccount($request);

        $pendingDemande = Demande::query()
            ->whereNotIn('statut', ['validee', 'rejetee'])
            ->whereNull('date_acceptation_client')
            ->where(function ($q): void {
                $q->whereNull('wizard_metadata->client_signature_status')
                    ->orWhere('wizard_metadata->client_signature_status', '!=', 'signee');
            })
            ->whereDoesntHave('validations', function ($q): void {
                $q->where('type_validation', 'client');
            })
            ->orderByDesc('id')
            ->first();

        return response()->json([
            'id' => $request->user()->id,
            'nom' => $request->user()->nom,
            'email' => $request->user()->email,
            'role' => $request->user()->role,
            'pending_demande_id' => $pendingDemande?->id,
            'pending_demande_numero' => $pendingDemande?->numero_demande,
        ]);
    }

    public function show(Request $request, Demande $demande): JsonResponse
    {
        $this->ensureSignatureAccount($request);

        $demande->loadMissing(['demandeType', 'client', 'vehicule', 'validations']);
        $meta = is_array($demande->wizard_metadata) ? $demande->wizard_metadata : [];
        $clientValidation = $demande->validations()
            ->where('type_validation', 'client')
            ->orderByDesc('id')
            ->first();

        return response()->json([
            'demande' => [
                'id' => $demande->id,
                'numero_demande' => $demande->numero_demande,
                'statut' => $demande->statut,
                'date_demande' => optional($demande->date_demande)->format('Y-m-d'),
                'type_demande' => [
                    'code' => $demande->demandeType?->code,
                    'libelle' => $demande->demandeType?->libelle,
                ],
                'client' => [
                    'nom' => $demande->client?->nom,
                    'cin' => $demande->client?->cin,
                    'telephone' => $demande->client?->telephone,
                ],
                'vehicule' => [
                    'immatriculation' => $demande->vehicule?->immatriculation,
                    'marque' => $demande->vehicule?->marque,
                    'numero_chassis' => $demande->vehicule?->numero_chassis,
                ],
                'validation_client' => [
                    'accord' => $this->wizardValidationAccordTriState($meta),
                    'refus_commentaire' => $meta['refus_commentaire'] ?? null,
                    'signature_status' => $meta['client_signature_status'] ?? null,
                    'signature_date' => $clientValidation?->date_validation?->toIso8601String(),
                    'signature_url' => $this->validationSignatureUrl($clientValidation),
                ],
            ],
        ]);
    }

    public function store(Request $request, Demande $demande): JsonResponse
    {
        $this->ensureSignatureAccount($request);

        $data = $request->validate([
            'validation_accord' => ['required', 'boolean'],
            'refus_commentaire' => ['nullable', 'string', 'max:2000'],
            'commentaire_validation' => ['nullable', 'string', 'max:4000'],
            'signature_data' => ['required', 'string'],
        ]);

        $meta = is_array($demande->wizard_metadata) ? $demande->wizard_metadata : [];
        $preRecordedAccord = $this->wizardValidationAccordTriState($meta);
        if ($preRecordedAccord !== null && (bool) $data['validation_accord'] !== $preRecordedAccord) {
            return response()->json([
                'message' => 'La décision du client est verrouillée (demande déjà traitée). Le client ne peut que signer.',
            ], 422);
        }

        $path = $this->storeInlineSignatureData((string) $data['signature_data'], 'signatures/validations/'.$demande->id);
        if ($path === null) {
            return response()->json(['message' => 'Format de signature invalide.'], 422);
        }

        DB::transaction(function () use ($request, $demande, $data, $path) {
            Validation::query()->create([
                'demande_id' => $demande->id,
                'intervention_id' => null,
                'type_validation' => 'client',
                'utilisateur_id' => $request->user()->id,
                'nom_externe' => $demande->client?->nom,
                'signature_data' => null,
                'signature_path' => $path,
                'commentaire' => $data['validation_accord'] ? ($data['commentaire_validation'] ?? null) : ($data['refus_commentaire'] ?? null),
            ]);

            $meta = is_array($demande->wizard_metadata) ? $demande->wizard_metadata : [];
            $meta['validation_accord'] = (bool) $data['validation_accord'];
            $meta['refus_commentaire'] = $data['validation_accord'] ? '' : trim((string) ($data['refus_commentaire'] ?? ''));
            $meta['commentaire_validation'] = trim((string) ($data['commentaire_validation'] ?? ''));
            $meta['client_signature_status'] = 'signee';
            $meta['client_signature_signed_at'] = now()->toIso8601String();

            $motifRefus = $data['validation_accord'] ? '' : trim((string) ($data['refus_commentaire'] ?? ''));
            $meta['refus_motif_attente_dv'] = ! $data['validation_accord'] && $motifRefus === '';

            $demande->wizard_metadata = $meta;
            $demande->date_acceptation_client = now();

            /* Renvoi signature : restaurer la décision précédente (validee/rejetee)
             * après re-signature, sinon la demande reste bloquée en brouillon. */
            $statutRestaure = null;
            if ((bool) $data['validation_accord'] && $demande->statut === 'brouillon') {
                $avant = $meta['statut_avant_renvoi_signature'] ?? null;
                if (in_array($avant, ['validee', 'rejetee'], true)) {
                    $demande->statut = $avant;
                    $statutRestaure = $avant;
                }
            }
            $meta['statut_avant_renvoi_signature'] = null;
            $demande->wizard_metadata = $meta;
            $demande->save();

            if ($statutRestaure !== null) {
                HistoriqueDemande::query()->create([
                    'demande_id' => $demande->id,
                    'ancien_statut' => 'brouillon',
                    'nouveau_statut' => $statutRestaure,
                    'utilisateur_id' => $request->user()->id,
                    'commentaire' => "Signature client renouvelée — statut d'origine restauré ({$statutRestaure}).",
                ]);
            }

            if (! $data['validation_accord'] && $motifRefus !== '') {
                app(DemandeRefusClientService::class)->applyClosure($demande->fresh(), $request->user(), $motifRefus);
            }
        });

        $demande->refresh();

        $motifRefus = ! $data['validation_accord'] ? trim((string) ($data['refus_commentaire'] ?? '')) : '';

        return response()->json([
            'message' => $data['validation_accord']
                ? 'Signature client enregistrée.'
                : ($motifRefus !== ''
                    ? 'Refus client enregistré — demande classée (Refus client).'
                    : 'Refus client enregistré. Le motif doit être complété par ADV/Admin à la validation finale.'),
            'validation_accord' => (bool) $data['validation_accord'],
            'signature_status' => 'signee',
            'statut' => $demande->statut,
            'rejet_categorie' => $demande->rejet_categorie,
            'refus_motif_attente_dv' => ! $data['validation_accord'] && $motifRefus === '',
        ]);
    }

    private function ensureSignatureAccount(Request $request): void
    {
        $user = $request->user();
        if (! $user || (string) $user->role !== 'signature_client') {
            abort(403, 'Compte signature requis.');
        }
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    private function wizardValidationAccordTriState(array $meta): ?bool
    {
        if (! array_key_exists('validation_accord', $meta)) {
            return null;
        }
        $raw = $meta['validation_accord'];
        if ($raw === true || $raw === 1 || $raw === '1' || $raw === 'true') {
            return true;
        }
        if ($raw === false || $raw === 0 || $raw === '0' || $raw === 'false') {
            return false;
        }

        return null;
    }

    private function validationSignatureUrl(?Validation $validation): ?string
    {
        if (! $validation || ! filled($validation->signature_path)) {
            return null;
        }

        return asset('storage/'.ltrim((string) $validation->signature_path, '/'));
    }

    private function storeInlineSignatureData(string $raw, string $targetDir): ?string
    {
        $s = trim($raw);
        if ($s === '') {
            return null;
        }
        if (! preg_match('/^data:(image\/[a-z0-9.+-]+);base64,(.+)$/i', $s, $m)) {
            return null;
        }
        $mime = strtolower((string) $m[1]);
        $b64 = preg_replace('/\s+/', '', (string) $m[2]) ?? '';
        $b64 = strtr($b64, '-_', '+/');
        $pad = strlen($b64) % 4;
        if ($pad > 0) {
            $b64 .= str_repeat('=', 4 - $pad);
        }
        $bin = base64_decode($b64, true);
        if (! is_string($bin) || $bin === '') {
            return null;
        }

        $ext = match ($mime) {
            'image/png' => 'png',
            'image/jpeg', 'image/jpg' => 'jpg',
            'image/gif' => 'gif',
            'image/webp' => 'webp',
            default => null,
        };
        if ($ext === null) {
            return null;
        }

        $safeDir = trim(str_replace('\\', '/', $targetDir), '/');
        if ($safeDir === '' || str_contains($safeDir, '..')) {
            return null;
        }
        $path = $safeDir.'/'.sha1($bin).'.'.$ext;
        Storage::disk('public')->put($path, $bin);

        return $path;
    }
}

