<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ConversationDetailResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $viewer = $request->user();

        return [
            'id' => $this->id,
            'demande_id' => $this->demande_id,
            'numero_demande' => $this->demande?->numero_demande,
            'demande_statut' => $this->demande?->statut,
            'is_group' => $this->is_group,
            'is_demande_default' => $this->is_demande_default,
            'name' => $this->name,
            'display_title' => $this->displayTitleFor($viewer),
            'subtitle' => $this->demandeSubtitle(),
            'created_by' => $this->whenLoaded('creator', fn () => [
                'id' => $this->creator->id,
                'nom' => $this->creator->nom,
                'role' => $this->creator->role,
                'role_label' => UserResource::roleLabelFr((string) $this->creator->role),
            ]),
            'participants' => $this->whenLoaded('participants', function () {
                return $this->participants->map(function ($p) {
                    return [
                        'user_id' => $p->user_id,
                        'nom' => $p->user?->nom,
                        'role' => $p->user?->role,
                        'role_label' => UserResource::roleLabelFr((string) ($p->user?->role ?? '')),
                        'joined_at' => $p->joined_at,
                    ];
                });
            }),
            'updated_at' => $this->updated_at,
        ];
    }
}
