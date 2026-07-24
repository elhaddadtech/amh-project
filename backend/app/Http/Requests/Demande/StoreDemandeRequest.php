<?php

namespace App\Http\Requests\Demande;

use App\Models\Demande;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDemandeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Demande::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'type_demande_id' => ['required', 'exists:demande_types,id'],
            'client_id' => ['required', 'exists:clients,id'],
            'vehicule_id' => [
                'required',
                Rule::exists('vehicules', 'id')->where('client_id', (int) $this->input('client_id')),
            ],
            'chronotachygraphe_id' => ['nullable', 'exists:chronotachygraphes,id'],
            'chauffeur_nom' => ['nullable', 'string', 'max:100'],
            'chauffeur_cin' => ['nullable', 'string', 'max:50'],
            'chauffeur_tel' => ['nullable', 'string', 'max:20'],
            'assigned_to' => ['nullable', 'exists:users,id'],
            'numero_ordre_service' => ['nullable', 'string', 'max:50'],
            'date_demande' => ['nullable', 'date'],
            'wizard_metadata' => ['nullable', 'array'],
            'wizard_metadata.commentaire_validation' => ['nullable', 'string', 'max:4000'],
        ];
    }
}
