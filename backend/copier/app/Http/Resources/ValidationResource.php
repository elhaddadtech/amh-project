<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class ValidationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $disk = 'public';
        $signatureUrl = null;
        if ($this->signature_path) {
            $signatureUrl = Storage::disk($disk)->url($this->signature_path);
            if (is_string($signatureUrl) && $signatureUrl !== ''
                && ! str_starts_with($signatureUrl, 'http://')
                && ! str_starts_with($signatureUrl, 'https://')) {
                $base = rtrim($request->getSchemeAndHttpHost(), '/');
                $signatureUrl = $base.'/'.ltrim($signatureUrl, '/');
            }
        }

        return [
            'id' => $this->id,
            'demande_id' => $this->demande_id,
            'intervention_id' => $this->intervention_id,
            'type_validation' => $this->type_validation,
            'nom_externe' => $this->nom_externe,
            'signature_data' => $this->signature_data,
            'signature_path' => $this->signature_path,
            'signature_url' => $signatureUrl,
            'date_validation' => $this->date_validation,
            'commentaire' => $this->commentaire,
            'utilisateur' => new UserResource($this->whenLoaded('utilisateur')),
        ];
    }
}
