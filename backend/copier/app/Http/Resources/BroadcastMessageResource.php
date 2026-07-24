<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BroadcastMessageResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $readAt = $this->viewer_read_at ?? null;

        return [
            'id' => $this->id,
            'sujet' => $this->sujet,
            'message' => $this->message,
            'is_sent' => $this->is_sent,
            'sent_at' => $this->sent_at,
            'created_at' => $this->created_at,
            'expediteur' => $this->whenLoaded('expediteur', fn () => [
                'id' => $this->expediteur->id,
                'nom' => $this->expediteur->nom,
                'role' => $this->expediteur->role,
                'role_label' => UserResource::roleLabelFr((string) $this->expediteur->role),
            ]),
            'read_at' => $readAt,
            'is_unread' => $readAt === null,
        ];
    }
}
