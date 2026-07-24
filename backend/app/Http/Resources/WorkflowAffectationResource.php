<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WorkflowAffectationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'etape' => $this->etape,
            'role_cible' => $this->role_cible,
            'date_debut' => $this->date_debut,
            'date_fin' => $this->date_fin,
            'statut' => $this->statut,
            'commentaire' => $this->commentaire,
            'created_at' => $this->created_at,
            'assigne_a' => new UserResource($this->whenLoaded('assigneA')),
            'assigne_par' => new UserResource($this->whenLoaded('assignePar')),
        ];
    }
}
