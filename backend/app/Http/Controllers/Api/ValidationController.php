<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ValidationResource;
use App\Models\Demande;
use App\Models\Intervention;
use App\Models\UserNotification;
use App\Models\Validation;
use App\Services\DemandeDefaultConversationSyncService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ValidationController extends Controller
{
    /** @var list<string> */
    private const RTS_AUDIT_STEP_IDS = [
        'creation',
        'vehicule',
        'chronotachygraphe',
        'traitement_verificateur',
        'questions_rtc',
        'photos_vehicule',
    ];

    public function store(Request $request, Demande $demande): ValidationResource|JsonResponse
    {
        $this->authorize('view', $demande);

        $data = $request->validate([
            'type_validation' => ['required', 'string', 'max:50'],
            'intervention_id' => ['nullable', 'exists:interventions,id'],
            'nom_externe' => ['nullable', 'string', 'max:100'],
            'signature_data' => ['nullable', 'string'],
            'signature_file' => ['nullable', 'file', 'max:8192'],
            'commentaire' => ['nullable', 'string'],
        ]);

        if (! empty($data['intervention_id'])) {
            $exists = Intervention::query()
                ->where('id', $data['intervention_id'])
                ->where('demande_id', $demande->id)
                ->exists();
            if (! $exists) {
                return response()->json(['message' => 'Intervention invalide pour cette demande.'], 422);
            }
        }

        $path = null;
        if ($request->hasFile('signature_file')) {
            $path = $request->file('signature_file')->store('signatures/validations/'.$demande->id, 'public');
        } elseif (! empty($data['signature_data'])) {
            $path = $this->storeInlineSignatureData((string) $data['signature_data'], 'signatures/validations/'.$demande->id);
            if ($path === null) {
                return response()->json(['message' => 'Format de signature invalide.'], 422);
            }
        }

        $validation = DB::transaction(function () use ($request, $demande, $data, $path) {
            $validation = Validation::query()->create([
                'demande_id' => $demande->id,
                'intervention_id' => $data['intervention_id'] ?? null,
                'type_validation' => $data['type_validation'],
                'utilisateur_id' => $request->user()->id,
                'nom_externe' => $data['nom_externe'] ?? null,
                'signature_data' => $path ? null : ($data['signature_data'] ?? null),
                'signature_path' => $path,
                'commentaire' => $data['commentaire'] ?? null,
            ]);

            $validation->load('utilisateur');

            if ($demande->statut === 'en_attente_validation_rts' && $this->isRtsStepAuditType((string) $data['type_validation'])) {
                $demande->refresh();
                $demande->load(['validations.utilisateur']);
                if ($this->allRtsAuditStepsLatestOk($demande)) {
                    $this->authorize('validateRts', $demande);
                    $demande->markAsValideeByRts(
                        $request->user()->id,
                        'Validation RTC — toutes les étapes du contrôle sont conformes',
                    );
                    $this->notifyValidatedAfterAutoRtc($demande);
                }
            }

            return $validation;
        });

        app(DemandeDefaultConversationSyncService::class)->syncForDemande($demande->fresh());

        $demandeStatut = $demande->fresh()->statut;

        return (new ValidationResource($validation))
            ->additional([
                'meta' => [
                    'demande_statut' => $demandeStatut,
                ],
            ]);
    }

    /**
     * Validation RTC automatique (6 étapes conformes) : même notification
     * `validated` que la validation manuelle (DemandeController::valider).
     */
    private function notifyValidatedAfterAutoRtc(Demande $demande): void
    {
        $demande->refresh();
        $demande->loadMissing(['demandeType', 'vehicule']);

        $type   = $demande->demandeType?->libelle ?? 'Demande';
        $numero = $demande->numero_demande ?? '#' . $demande->id;
        $message = "Votre {$type} n°{$numero} a été validée par le RTC";

        UserNotification::query()->where('demande_id', $demande->id)->delete();

        $userIds = collect([$demande->creator?->id, $demande->assignedUser?->id])
            ->filter()
            ->unique()
            ->values();

        foreach ($userIds as $userId) {
            UserNotification::create([
                'user_id'    => $userId,
                'type'       => 'validated',
                'demande_id' => $demande->id,
                'message'    => $message,
                'created_at' => now(),
            ]);
        }
    }

    private function isRtsStepAuditType(string $type): bool
    {
        foreach (self::RTS_AUDIT_STEP_IDS as $stepId) {
            $prefix = 'rts_step_'.$stepId;
            if ($type === $prefix.'_ok' || $type === $prefix.'_nok' || $type === $prefix) {
                return true;
            }
        }

        return false;
    }

    private function allRtsAuditStepsLatestOk(Demande $demande): bool
    {
        $family = ['rts', 'sous_rts', 'admin'];
        $validations = $demande->validations
            ->sortByDesc(fn ($v) => $v->date_validation?->getTimestamp() ?? $v->id)
            ->values();

        foreach (self::RTS_AUDIT_STEP_IDS as $stepId) {
            $prefix = 'rts_step_'.$stepId;
            $latest = $validations->first(function ($v) use ($prefix, $family) {
                $role = strtolower((string) ($v->utilisateur?->role ?? ''));
                if (! in_array($role, $family, true)) {
                    return false;
                }
                $t = (string) $v->type_validation;

                return $t === $prefix.'_ok' || $t === $prefix.'_nok' || $t === $prefix;
            });
            if (! $latest instanceof Validation) {
                return false;
            }
            $t = (string) $latest->type_validation;
            if ($t === $prefix.'_nok' || str_ends_with($t, '_nok')) {
                return false;
            }
            if ($t !== $prefix.'_ok' && ! str_ends_with($t, '_ok')) {
                return false;
            }
        }

        return true;
    }

    private function storeInlineSignatureData(string $raw, string $targetDir): ?string
    {
        $decoded = $this->decodeInlineSignatureImage($raw);
        if (! is_array($decoded)) {
            return null;
        }
        $mime = $decoded['mime'];
        $bin = $decoded['bin'];

        $ext = match ($mime) {
            'image/png' => 'png',
            'image/jpeg', 'image/jpg' => 'jpg',
            'image/gif' => 'gif',
            'image/webp' => 'webp',
            'image/svg+xml' => 'svg',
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

    /**
     * @return array{mime:string,bin:string}|null
     */
    private function decodeInlineSignatureImage(mixed $raw, int $depth = 0): ?array
    {
        if ($raw === null) {
            return null;
        }
        $s = trim((string) $raw);
        if ($s === '') {
            return null;
        }

        if ($depth < 2 && (str_starts_with($s, '{') || str_starts_with($s, '['))) {
            $decoded = json_decode($s, true);
            if (is_array($decoded)) {
                foreach (['signature_data', 'image', 'data', 'dataUrl', 'url', 'src'] as $k) {
                    if (! empty($decoded[$k])) {
                        $nested = $this->decodeInlineSignatureImage($decoded[$k], $depth + 1);
                        if ($nested !== null) {
                            return $nested;
                        }
                    }
                }
            }
        }

        if (stripos($s, '<svg') !== false && stripos($s, '</svg>') !== false) {
            return ['mime' => 'image/svg+xml', 'bin' => $s];
        }

        if (preg_match('/^data:(image\/[a-z0-9.+-]+);base64,(.+)$/i', $s, $m)) {
            $declaredMime = strtolower((string) ($m[1] ?? ''));
            $b64 = $this->normalizeBase64Chunk((string) ($m[2] ?? ''));
            if ($b64 === null) {
                return null;
            }
            $bin = @base64_decode($b64, true);
            if ($bin === false || $bin === '') {
                return null;
            }
            $mime = $this->detectMimeFromBinary($bin);
            if ($mime === null) {
                return null;
            }

            return ['mime' => $mime ?: $declaredMime, 'bin' => $bin];
        }

        $b64 = $this->normalizeBase64Chunk($s);
        if ($b64 === null) {
            return null;
        }
        $bin = @base64_decode($b64, true);
        if ($bin === false || $bin === '' || strlen($bin) < 8) {
            return null;
        }

        $mime = $this->detectMimeFromBinary($bin);

        if ($mime === null) {
            return null;
        }

        return ['mime' => $mime, 'bin' => $bin];
    }

    private function normalizeBase64Chunk(string $raw): ?string
    {
        $b64 = preg_replace('/\s+/', '', $raw) ?? '';
        if ($b64 === '') {
            return null;
        }
        $b64 = strtr($b64, '-_', '+/');
        $pad = strlen($b64) % 4;
        if ($pad > 0) {
            $b64 .= str_repeat('=', 4 - $pad);
        }

        return $b64;
    }

    private function detectMimeFromBinary(string $bin): ?string
    {
        if (str_starts_with($bin, "\x89PNG\r\n\x1a\n")) {
            return 'image/png';
        }
        if (str_starts_with($bin, "\xFF\xD8\xFF")) {
            return 'image/jpeg';
        }
        if (str_starts_with($bin, 'GIF87a') || str_starts_with($bin, 'GIF89a')) {
            return 'image/gif';
        }
        if (str_starts_with($bin, 'RIFF') && str_contains($bin, 'WEBP')) {
            return 'image/webp';
        }
        if (stripos($bin, '<svg') !== false && stripos($bin, '</svg>') !== false) {
            return 'image/svg+xml';
        }

        return null;
    }
}
