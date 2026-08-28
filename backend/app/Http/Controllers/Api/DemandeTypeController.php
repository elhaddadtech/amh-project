<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\DemandeTypeResource;
use App\Models\DemandeType;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class DemandeTypeController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', DemandeType::class);

        $types = DemandeType::query()->where('actif', true)->orderBy('id')->get();

        return DemandeTypeResource::collection($types);
    }

    /**
     * Types de demande actifs, exposés publiquement (page de connexion).
     */
    public function publicList(Request $request): AnonymousResourceCollection
    {
        $types = DemandeType::query()->where('actif', true)->orderBy('id')->get();

        return DemandeTypeResource::collection($types);
    }

    public function update(Request $request, DemandeType $demandeType): DemandeTypeResource
    {
        $this->authorize('update', $demandeType);

        $data = $request->validate([
            'workflow_definition' => ['nullable', 'array'],
            'libelle' => ['sometimes', 'string', 'max:100'],
            'description' => ['nullable', 'string'],
            'actif' => ['sometimes', 'boolean'],
        ]);

        $demandeType->update($data);

        return new DemandeTypeResource($demandeType->fresh());
    }
}
