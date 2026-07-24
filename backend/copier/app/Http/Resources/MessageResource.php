<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MessageResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'demande_id' => $this->demande_id,
            'type' => $this->type,
            'sujet' => $this->sujet,
            'contenu' => $this->contenu,
            'est_lu' => $this->est_lu,
            'lu_le' => $this->lu_le,
            'est_archive' => $this->est_archive,
            'created_at' => $this->created_at,
            'expediteur' => $this->whenLoaded('expediteur', fn () => [
                'id' => $this->expediteur->id,
                'nom' => $this->expediteur->nom,
                'role' => $this->expediteur->role,
                'role_label' => UserResource::roleLabelFr((string) $this->expediteur->role),
            ]),
            'destinataire' => $this->whenLoaded('destinataire', fn () => [
                'id' => $this->destinataire->id,
                'nom' => $this->destinataire->nom,
                'role' => $this->destinataire->role,
                'role_label' => UserResource::roleLabelFr((string) $this->destinataire->role),
            ]),
        ];
    }
}
