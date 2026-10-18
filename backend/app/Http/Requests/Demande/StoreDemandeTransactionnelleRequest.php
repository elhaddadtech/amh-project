<?php

namespace App\Http\Requests\Demande;

use App\Models\Demande;
use App\Models\DemandeType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDemandeTransactionnelleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Demande::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $client = $this->input('client');
        if (is_array($client) && array_key_exists('ice', $client) && $client['ice'] === '') {
            $client['ice'] = null;
            $this->merge(['client' => $client]);
        }

        $vehicule = $this->input('vehicule');
        if (is_array($vehicule) && isset($vehicule['numero_chassis']) && is_string($vehicule['numero_chassis'])) {
            $vehicule['numero_chassis'] = mb_substr(trim($vehicule['numero_chassis']), 0, 50);
            $this->merge(['vehicule' => $vehicule]);
        }
        if (is_array($vehicule) && array_key_exists('kilometrage_actuel', $vehicule) && is_string($vehicule['kilometrage_actuel'])) {
            $vehicule['kilometrage_actuel'] = str_replace(',', '.', trim($vehicule['kilometrage_actuel']));
            $this->merge(['vehicule' => $vehicule]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'client_id' => ['nullable', 'integer', 'exists:clients,id'],
            'client' => ['nullable', 'array'],
            'client.nom' => [
                Rule::excludeIf(fn () => $this->filled('client_id')),
                'nullable',
                'string',
                'max:100',
            ],
            'client.ice' => [
                Rule::excludeIf(fn () => $this->filled('client_id')),
                'nullable',
                'string',
                'max:50',
                Rule::unique('clients', 'ice'),
            ],
            'client.cin' => [Rule::excludeIf(fn () => $this->filled('client_id')), 'nullable', 'string', 'max:50'],
            'client.adresse' => [Rule::excludeIf(fn () => $this->filled('client_id')), 'nullable', 'string'],
            'client.telephone' => [Rule::excludeIf(fn () => $this->filled('client_id')), 'nullable', 'string', 'max:20'],
            'client.email' => [Rule::excludeIf(fn () => $this->filled('client_id')), 'nullable', 'email', 'max:100'],
            'client.contact_personne' => [Rule::excludeIf(fn () => $this->filled('client_id')), 'nullable', 'string', 'max:100'],

            'vehicule_id' => ['nullable', 'integer', 'exists:vehicules,id'],
            'vehicule' => ['nullable', 'array'],
            'vehicule.immatriculation' => [
                Rule::excludeIf(fn () => $this->filled('vehicule_id')),
                'required_without:vehicule_id',
                'string',
                'max:20',
            ],
            'vehicule.numero_chassis' => [
                Rule::excludeIf(fn () => $this->filled('vehicule_id')),
                'required_without:vehicule_id',
                'string',
                'max:50',
            ],
            'vehicule.marque' => [Rule::excludeIf(fn () => $this->filled('vehicule_id')), 'required_without:vehicule_id', 'string', 'max:50'],
            'vehicule.type_vehicule' => [Rule::excludeIf(fn () => $this->filled('vehicule_id')), 'required_without:vehicule_id', 'string', 'max:50'],
            'vehicule.date_mec' => [Rule::excludeIf(fn () => $this->filled('vehicule_id')), 'nullable', 'date'],
            'vehicule.proprietaire' => [Rule::excludeIf(fn () => $this->filled('vehicule_id')), 'required_without:vehicule_id', 'string', 'max:100'],
            'vehicule.kilometrage_actuel' => [Rule::excludeIf(fn () => $this->filled('vehicule_id')), 'nullable', 'numeric', 'min:0'],

            'chronotachygraphe_id' => ['nullable', 'integer', 'exists:chronotachygraphes,id'],
            'chronotachygraphe' => ['nullable', 'array'],
            'chronotachygraphe.marque' => [Rule::excludeIf(fn () => $this->filled('chronotachygraphe_id')), 'nullable', 'string', 'max:50'],
            'chronotachygraphe.type_modele' => [Rule::excludeIf(fn () => $this->filled('chronotachygraphe_id')), 'nullable', 'string', 'max:50'],
            'chronotachygraphe.numero_serie' => [
                Rule::excludeIf(fn () => $this->filled('chronotachygraphe_id')),
                'nullable',
                'string',
                'max:50',
            ],
            'chronotachygraphe.annee_fabrication' => [Rule::excludeIf(fn () => $this->filled('chronotachygraphe_id')), 'nullable', 'integer', 'min:1970', 'max:2100'],
            'chronotachygraphe.numero_homologation' => [Rule::excludeIf(fn () => $this->filled('chronotachygraphe_id')), 'nullable', 'string', 'max:50'],
            'chronotachygraphe.v_max' => [Rule::excludeIf(fn () => $this->filled('chronotachygraphe_id')), 'nullable', 'integer'],
            'chronotachygraphe.voltage' => [Rule::excludeIf(fn () => $this->filled('chronotachygraphe_id')), 'nullable', 'in:12V,24V'],

            'type_demande_id' => ['required', 'exists:demande_types,id'],
            'for_signature_only' => ['nullable', 'boolean'],
            'assigned_to' => ['nullable', 'exists:users,id'],
            'numero_ordre_service' => ['nullable', 'string', 'max:50'],
            'date_demande' => ['nullable', 'date'],
            'wizard_metadata' => ['nullable', 'array'],
            'wizard_metadata.for_signature_only' => ['nullable', 'boolean'],
            'wizard_metadata.commentaire_validation' => ['nullable', 'string', 'max:4000'],
            'chauffeur_nom' => ['nullable', 'string', 'max:100'],
            'chauffeur_cin' => ['nullable', 'string', 'max:50'],
            'chauffeur_tel' => ['nullable', 'string', 'max:20'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $typeId = $this->input('type_demande_id');
            if (! $typeId) {
                return;
            }

            $type = DemandeType::query()->find($typeId);
            if (! $type || $type->code !== 'installation') {
                return;
            }

            if ($this->filled('chronotachygraphe_id')) {
                return;
            }

            $c = $this->input('chronotachygraphe', []);
            $checks = [
                'marque' => 'La marque du chronotachygraphe est obligatoire pour une installation.',
                'type_modele' => 'Le type / modèle du chronotachygraphe est obligatoire pour une installation.',
                'numero_serie' => 'Le numéro de série du chronotachygraphe est obligatoire pour une installation.',
                'annee_fabrication' => 'L’année de fabrication est obligatoire pour une installation.',
                'v_max' => 'La V max est obligatoire pour une installation.',
                'numero_homologation' => 'Le numéro d’homologation est obligatoire pour une installation.',
            ];

            foreach ($checks as $field => $message) {
                $val = $c[$field] ?? null;
                if ($val === null || $val === '') {
                    $validator->errors()->add('chronotachygraphe.'.$field, $message);
                }
            }
        });
    }
}
