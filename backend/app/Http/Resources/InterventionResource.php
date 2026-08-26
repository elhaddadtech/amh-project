<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InterventionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'demande_id' => $this->demande_id,
            'prestation_codes' => $this->whenLoaded('demande', fn () => $this->demande->effectivePrestationCodes()),
            'lwk_retraitement_en_cours' => $this->whenLoaded('demande', fn () => (bool) (
                is_array($this->demande->wizard_metadata)
                    && ($this->demande->wizard_metadata['lwk_retraitement_en_cours'] ?? false) === true
            )),
            'phase' => $this->phase,
            'type_intervention' => $this->type_intervention,
            'technicien_id' => $this->technicien_id,
            'date_intervention' => $this->date_intervention,
            'heure_debut' => $this->heure_debut,
            'heure_fin' => $this->heure_fin,
            'temperature_controle' => $this->temperature_controle,
            'lieu_controle' => $this->lieu_controle,
            'observations_generales' => $this->observations_generales,
            'metadata_vai' => $this->metadata_vai,
            'technicien' => new UserResource($this->whenLoaded('technicien')),
            'conditions_prealable' => $this->whenLoaded('conditionsPrealable'),
            'plombages_controle' => $this->whenLoaded('plombagesControle'),
            'controle_disque' => $this->whenLoaded('controleDisque'),
            'essais_metrologique' => $this->whenLoaded('essaisMetrologique'),
            'test_1000m' => $this->whenLoaded('test1000m'),
            'reponses_questions' => $this->whenLoaded('reponsesQuestions', function () {
                return $this->reponsesQuestions->map(function ($r) {
                    return [
                        'id' => $r->id,
                        'question_id' => $r->question_id,
                        'question_text' => $r->question?->question_text,
                        'question_categorie' => $r->question?->categorie,
                        'reponse_ok_nok' => $r->reponse_ok_nok,
                        'reponse_valeur' => $r->reponse_valeur,
                        'reponse_texte' => $r->reponse_texte,
                        'observation' => $r->observation,
                    ];
                })->values();
            }),
            'photos_vehicule' => PhotoVehiculeResource::collection($this->whenLoaded('photosVehicule')),
            'lwk_historiques' => $this->whenLoaded('lwkHistoriques', function () {
                return $this->lwkHistoriques->map(function ($h) {
                    return [
                        'id' => $h->id,
                        'tentative' => $h->tentative,
                        'anciennes' => $h->anciennes,
                        'nouvelles' => $h->nouvelles,
                        'modifie_par' => $h->modifie_par,
                        'modificateur_nom' => $h->modificateur?->nom,
                        'modificateur_role' => $h->modificateur?->role_label ?? $h->modificateur?->role,
                        'created_at' => $h->created_at?->toIso8601String(),
                    ];
                })->values();
            }),
        ];
    }
}
