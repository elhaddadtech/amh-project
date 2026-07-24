<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PhotoDocumentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'client_id' => $this->client_id,
            'demande_id' => $this->demande_id,
            'type_document' => $this->type_document,
            'chemin_fichier' => $this->chemin_fichier,
            'url' => $this->fichierApiUrl($request),
            'description' => $this->description,
            'date_scan' => $this->date_scan,
        ];
    }

    private function fichierApiUrl(Request $request): ?string
    {
        if (! $this->chemin_fichier) {
            return null;
        }

        return rtrim($request->getSchemeAndHttpHost(), '/').'/api/photos-documents/'.$this->id.'/fichier';
    }
}
