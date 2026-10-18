<?php

namespace App\Http\Requests\Demande;

use App\Models\Demande;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDemandeRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Demande|null $demande */
        $demande = $this->route('demande');

        return $demande && ($this->user()?->can('update', $demande) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Demande $demande */
        $demande = $this->route('demande');

        return [
            'type_demande_id' => ['sometimes', 'exists:demande_types,id'],
            'client_id' => ['sometimes', 'exists:clients,id'],
            'vehicule_id' => [
                'sometimes',
                Rule::exists('vehicules', 'id')->where(
                    'client_id',
                    (int) ($this->input('client_id') ?? $demande->client_id),
                ),
            ],
            'chronotachygraphe_id' => ['nullable', 'exists:chronotachygraphes,id'],
            'assigned_to' => ['sometimes', 'nullable', 'exists:users,id'],
            'finaliser_creation' => ['sometimes', 'nullable', 'boolean'],
            'chauffeur_nom' => ['nullable', 'string', 'max:100'],
            'chauffeur_cin' => ['nullable', 'string', 'max:50'],
            'chauffeur_tel' => ['nullable', 'string', 'max:20'],
            'wizard_metadata' => ['sometimes', 'nullable', 'array'],
            'date_demande' => ['sometimes', 'nullable', 'date'],
        ];
    }
}
