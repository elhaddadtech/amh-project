<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\DemandeResource;
use App\Models\Demande;
use App\Models\HistoriqueDemande;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DemandeHistoriqueController extends Controller
{
    private const ALLOWED_EMAIL = 'a.elhaddad@uca.ac.ma';

    public function show(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user || strcasecmp((string) $user->email, self::ALLOWED_EMAIL) !== 0) {
            return response()->json(['message' => 'Acces non autorise.'], 403);
        }

        $data = $request->validate([
            'q' => ['required', 'string', 'max:80'],
        ]);

        $query = trim((string) $data['q']);
        $variants = $this->demandeNumeroVariants($query);

        $demande = Demande::query()
            ->withTrashed()
            ->where(function ($q) use ($query, $variants) {
                if (ctype_digit($query)) {
                    $q->orWhere('id', (int) $query);
                }

                foreach ($variants as $variant) {
                    $q->orWhere('numero_demande', $variant)
                        ->orWhere('numero_ordre_service', $variant)
                        ->orWhere('numero_rapport_verification', $variant)
                        ->orWhere('numero_certificat', $variant)
                        ->orWhere('numero_fiche_intervention', $variant);
                }
            })
            ->first();

        if (! $demande) {
            return response()->json([
                'message' => 'Demande introuvable pour cette recherche.',
                'searched' => $query,
                'variants' => $variants,
            ], 404);
        }

        $demande->load([
            'demandeType',
            'client',
            'vehicule.client',
            'chronotachygraphe',
            'creator',
            'assignedUser',
            'workflowAffectations.assigneA',
            'workflowAffectations.assignePar',
            'historique.utilisateur',
            'interventions.technicien',
            'interventions.creator',
            'interventions.conditionsPrealable',
            'interventions.plombagesControle',
            'interventions.controleDisque',
            'interventions.essaisMetrologique',
            'interventions.test1000m',
            'interventions.reponsesQuestions.question',
            'interventions.photosVehicule.prisePar',
            'interventions.lwkHistoriques.modificateur',
            'photosDocuments',
            'validations.utilisateur',
            'latestRejet',
        ]);

        return response()->json([
            'data' => (new DemandeResource($demande))->resolve($request),
            'meta' => [
                'searched' => $query,
                'variants' => $variants,
                'historique_count' => $demande->historique->count(),
                'interventions_count' => $demande->interventions->count(),
            ],
        ]);
    }

    /**
     * Restaure une demande supprimée (suppression annulée). Réservé au compte superadmin.
     */
    public function restore(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        if (! $user || strcasecmp((string) $user->email, self::ALLOWED_EMAIL) !== 0) {
            return response()->json(['message' => 'Acces non autorise.'], 403);
        }

        $demande = Demande::withTrashed()->find($id);
        if (! $demande) {
            return response()->json(['message' => 'Demande introuvable.'], 404);
        }
        if (! $demande->trashed()) {
            return response()->json(['message' => 'Cette demande n’est pas supprimée.'], 422);
        }

        $demande->restore();

        // Trace pour traçabilité (cohérent avec le reste de l'historique).
        HistoriqueDemande::query()->create([
            'demande_id'     => $demande->id,
            'ancien_statut'  => $demande->statut,
            'nouveau_statut' => $demande->statut,
            'utilisateur_id' => $user->id,
            'commentaire'    => 'Suppression annulée : demande restaurée ('.$user->email.').',
        ]);

        return response()->json([
            'message' => 'Demande restaurée avec succès.',
            'id'      => $demande->id,
        ]);
    }

    /**
     * @return list<string>
     */
    private function demandeNumeroVariants(string $raw): array
    {
        $normalized = preg_replace('/\s+/', '', trim($raw)) ?? '';
        $variants = [$raw, $normalized];

        if (preg_match('/^(\d{1,6})\/(\d{2}|\d{4})$/', $normalized, $m)) {
            $numero = str_pad($m[1], 4, '0', STR_PAD_LEFT);
            $year = $m[2];
            if (strlen($year) === 2) {
                $variants[] = $numero.'/'.$year;
                $variants[] = $numero.'/20'.$year;
            } else {
                $variants[] = $numero.'/'.$year;
                $variants[] = $numero.'/'.substr($year, -2);
            }
        }

        return array_values(array_unique(array_filter(array_map('trim', $variants), static fn ($v) => $v !== '')));
    }
}
