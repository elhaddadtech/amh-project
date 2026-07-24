<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PhotoVehiculeResource extends JsonResource
{
    private function publicUrl(Request $request): ?string
    {
        if (! $this->chemin_fichier) {
            return null;
        }
        
        return rtrim($request->getSchemeAndHttpHost(), '/').'/api/photos-vehicule/'.$this->id.'/fichier';
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'intervention_id' => $this->intervention_id,
            'type_photo' => $this->type_photo,
            'description' => $this->description,
            'chemin_fichier' => $this->chemin_fichier,
            'url' => $this->publicUrl($request),
            'date_prise' => $this->date_prise,
            'prise_par' => $this->prise_par,
            'prise_par_role' => $this->whenLoaded('prisePar', fn () => $this->prisePar?->role),
        ];
    }
}
