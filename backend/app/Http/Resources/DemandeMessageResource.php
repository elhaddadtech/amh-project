<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DemandeMessageResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'demande_id' => $this->demande_id,
            'message' => $this->message,
            'destinataire_ids' => $this->destinataire_ids ?? [],
            'read_by_user_ids' => $this->read_by_user_ids ?? [],
            'created_at' => $this->created_at,
            'expediteur' => $this->whenLoaded('expediteur', fn () => [
                'id' => $this->expediteur->id,
                'nom' => $this->expediteur->nom,
                'role' => $this->expediteur->role,
                'role_label' => UserResource::roleLabelFr((string) $this->expediteur->role),
            ]),
        ];
    }
}
