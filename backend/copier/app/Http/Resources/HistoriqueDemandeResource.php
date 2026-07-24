<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class HistoriqueDemandeResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'ancien_statut' => $this->ancien_statut,
            'nouveau_statut' => $this->nouveau_statut,
            'commentaire' => $this->commentaire,
            'date_changement' => $this->date_changement,
            'utilisateur' => new UserResource($this->whenLoaded('utilisateur')),
        ];
    }
}
