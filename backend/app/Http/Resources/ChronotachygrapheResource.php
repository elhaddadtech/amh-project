<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ChronotachygrapheResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'marque' => $this->marque,
            'type_modele' => $this->type_modele,
            'numero_serie' => $this->numero_serie,
            'annee_fabrication' => $this->annee_fabrication,
            'numero_homologation' => $this->numero_homologation,
            'v_max' => $this->v_max,
            'voltage' => $this->voltage,
            'circonference_installee' => $this->circonference_installee,
            'circonference_corrigee' => $this->circonference_corrigee,
            'coefficient_w_installe' => $this->coefficient_w_installe,
            'coefficient_w_corrige' => $this->coefficient_w_corrige,
            'constante_k_installe' => $this->constante_k_installe,
            'constante_k_corrige' => $this->constante_k_corrige,
            'date_installation' => $this->date_installation,
            'date_dernier_controle' => $this->date_dernier_controle,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
