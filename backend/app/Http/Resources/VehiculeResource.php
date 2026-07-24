<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class VehiculeResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'client_id' => $this->client_id,
            'immatriculation' => $this->immatriculation,
            'numero_chassis' => $this->numero_chassis,
            'marque' => $this->marque,
            'type_vehicule' => $this->type_vehicule,
            'date_mec' => $this->date_mec,
            'kilometrage_actuel' => $this->kilometrage_actuel,
            'proprietaire' => $this->proprietaire,
            'client' => new ClientResource($this->whenLoaded('client')),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
