<?php

namespace App\Http\Resources;

use App\Models\AppSetting;
use App\Models\PhotoDocument;
use App\Models\Validation;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class DemandeResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    /**
     * @return list<string>
     */
    private function prestationCodesFromWizard(): array
    {
        $meta = $this->wizard_metadata;
        if (is_array($meta) && isset($meta['prestation_codes']) && is_array($meta['prestation_codes'])) {
            $out = [];
            foreach ($meta['prestation_codes'] as $c) {
                if (is_string($c) && trim($c) !== '') {
                    $out[] = strtolower(trim($c));
                }
            }

            return array_values(array_unique($out));
        }

        $code = $this->demandeType?->code;
        if (is_string($code) && $code !== '') {
            return [strtolower($code)];
        }

        return [];
    }

    public function toArray(Request $request): array
    {
        $documents = $request->attributes->get('demande_documents');

        return [
            'id' => $this->id,
            'numero_demande' => $this->numero_demande,
            'statut' => $this->statut,
            'prestation_codes' => $this->prestationCodesFromWizard(),
            'workflow_stage' => $this->workflow_stage,
            'current_phase' => $this->current_phase,
            'chauffeur_nom' => $this->chauffeur_nom,
            'chauffeur_cin' => $this->chauffeur_cin,
            'chauffeur_tel' => $this->chauffeur_tel,
            'numero_ordre_service' => $this->numero_ordre_service,
            'numero_rapport_verification' => $this->numero_rapport_verification,
            'numero_fiche_intervention' => $this->numero_fiche_intervention,
            'numero_certificat' => $this->numero_certificat,
            'numero_certificat_provisoire' => $this->numero_certificat_provisoire,
            'date_demande' => $this->date_demande,
            'date_acceptation_client' => $this->date_acceptation_client,
            'date_debut_traitement' => $this->date_debut_traitement,
            'date_fin_traitement' => $this->date_fin_traitement,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'deleted_at' => $this->deleted_at,
            'demande_type' => new DemandeTypeResource($this->whenLoaded('demandeType')),
            'client' => new ClientResource($this->whenLoaded('client')),
            'vehicule' => new VehiculeResource($this->whenLoaded('vehicule')),
            'chronotachygraphe' => new ChronotachygrapheResource($this->whenLoaded('chronotachygraphe')),
            'created_by_user' => new UserResource($this->whenLoaded('creator')),
            'assigned_to' => $this->assigned_to,
            'assigned_user' => new UserResource($this->whenLoaded('assignedUser')),
            'workflow_affectations' => WorkflowAffectationResource::collection($this->whenLoaded('workflowAffectations')),
            'historique' => HistoriqueDemandeResource::collection($this->whenLoaded('historique')),
            'interventions' => InterventionResource::collection($this->whenLoaded('interventions')),
            'intervenant_installation_nom' => $this->whenLoaded('historiqueClotureTechnicien', fn () => $this->intervenantClotureNom('installateur')),
            'intervenant_verification_nom' => $this->whenLoaded('historiqueClotureTechnicien', fn () => $this->intervenantClotureNom('verificateur')),
            'photos_documents' => $this->whenLoaded('photosDocuments', fn () => PhotoDocumentResource::collection(PhotoDocument::latestClientScopedPair($this->photosDocuments))),
            'photos_documents_historique' => $this->whenLoaded('photosDocuments', fn () => PhotoDocumentResource::collection($this->photosDocuments)),
            'validations' => ValidationResource::collection($this->whenLoaded('validations')),
            'wizard_metadata' => $this->wizard_metadata,
            'reverification_fiche_terrain' => AppSetting::reverificationFicheTerrainRequired(),
            'rejet_categorie' => $this->statut === 'rejetee'
                ? ($this->isRejetRefusClient() ? 'refus_client' : ($this->isRejetNok() ? 'nok' : 'non_conforme'))
                : null,
            'motif_rejet' => $this->when(
                $this->relationLoaded('latestRejet'),
                fn () => $this->latestRejet?->description
            ),
            'signalement_reaffectation_at' => $this->signalement_reaffectation_at,
            'signalement_reaffectation_motif' => $this->signalement_reaffectation_motif,
            'a_signalement_reaffectation' => $this->signalement_reaffectation_at !== null,
            'can_resend_signature' => $this->computeCanResendSignature(),
            'documents' => $this->when(is_array($documents), fn () => $documents),
        ];
    }

    /** Nom du technicien qui a réellement terminé l'intervention du rôle donné (dernière entrée d'historique). */
    private function intervenantClotureNom(string $role): ?string
    {
        $entree = $this->historiqueClotureTechnicien
            ->filter(fn ($h) => strtolower((string) ($h->utilisateur?->role ?? '')) === $role)
            ->sortByDesc('id')
            ->first();

        return $entree?->utilisateur?->nom ?: null;
    }

    private function computeCanResendSignature(): bool
    {
        if ((string) $this->statut === 'annulee') {
            return false;
        }

        $meta = is_array($this->wizard_metadata) ? $this->wizard_metadata : [];
        $sigStatus = isset($meta['client_signature_status']) ? strtolower(trim((string) $meta['client_signature_status'])) : '';

        $signedInMeta = $sigStatus === 'signee';
        $hasAcceptanceDate = $this->date_acceptation_client !== null;
        $decisionRecorded = array_key_exists('validation_accord', $meta)
            && in_array($meta['validation_accord'], [true, false, 1, 0, '1', '0', 'true', 'false'], true);

        if ($this->relationLoaded('validations')) {
            $validation = $this->validations
                ->where('type_validation', 'client')
                ->first();
            if ($validation && filled($validation->signature_path)) {
                $fileExists = Storage::disk('public')->exists(ltrim((string) $validation->signature_path, '/'));
                if (! $fileExists) {
                    return true;
                }
            }
        }

        if (! $signedInMeta && ! $hasAcceptanceDate) {
            if ($this->isAwaitingClientSignatureOnTablet()) {
                return false;
            }

            return $decisionRecorded;
        }

        return false;
    }
}
