<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ConversationSummaryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $viewer = $request->user();
        $unread = $this->unreadCountForUser((int) $viewer->id);

        $preview = '';
        $previewAt = null;
        if ($this->relationLoaded('latestMessage') && $this->latestMessage) {
            $preview = mb_substr((string) $this->latestMessage->message, 0, 120);
            $previewAt = $this->latestMessage->created_at;
        }

        return [
            'id' => $this->id,
            'demande_id' => $this->demande_id,
            'numero_demande' => $this->demande?->numero_demande,
            'is_group' => $this->is_group,
            'is_demande_default' => $this->is_demande_default,
            'name' => $this->name,
            'display_title' => $this->displayTitleFor($viewer),
            'subtitle' => $this->demandeSubtitle(),
            'participant_count' => $this->whenCounted('participants', (int) $this->participants_count),
            'preview' => $preview,
            'preview_at' => $previewAt,
            'updated_at' => $this->updated_at,
            'unread_count' => $unread,
        ];
    }
}
