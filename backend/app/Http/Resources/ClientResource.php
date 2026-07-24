<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ClientResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nom' => $this->nom,
            'ice' => $this->ice,
            'cin' => $this->cin,
            'adresse' => $this->adresse,
            'telephone' => $this->telephone,
            'email' => $this->email,
            'contact_personne' => $this->contact_personne,
            'vehicules_count' => (int) ($this->vehicules_count ?? 0),
            'demandes_count' => (int) ($this->demandes_count ?? 0),
            'immatriculations' => $this->whenLoaded(
                'vehicules',
                fn () => $this->vehicules->pluck('immatriculation')->filter()->values()->all(),
            ),
            /** Pour affichage wizard : paires immat. / châssis */
            'vehicules' => $this->whenLoaded(
                'vehicules',
                fn () => $this->vehicules
                    ->map(static fn ($v) => [
                        'id' => $v->id,
                        'marque' => $v->marque,
                        'proprietaire' => $v->proprietaire,
                        'immatriculation' => $v->immatriculation,
                        'numero_chassis' => $v->numero_chassis,
                        'date_mec' => $v->date_mec?->format('Y-m-d'),
                        'type_vehicule' => $v->type_vehicule,
                    ])
                    ->values()
                    ->all(),
            ),
            'default_chronotachygraphe' => $this->whenLoaded(
                'defaultChronotachygraphe',
                fn () => $this->defaultChronotachygraphe
                    ? (new ChronotachygrapheResource($this->defaultChronotachygraphe))->resolve()
                    : null,
            ),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
