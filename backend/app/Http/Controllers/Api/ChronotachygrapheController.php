<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ChronotachygrapheResource;
use App\Models\Chronotachygraphe;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ChronotachygrapheController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Chronotachygraphe::class);

        $query = Chronotachygraphe::query()->orderByDesc('id');

        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('numero_serie', 'like', '%'.$search.'%')
                    ->orWhere('marque', 'like', '%'.$search.'%');
            });
        }

        $perPage = min((int) $request->query('per_page', 50), 100);

        return ChronotachygrapheResource::collection($query->paginate($perPage));
    }

    public function store(Request $request): ChronotachygrapheResource
    {
        $this->authorize('create', Chronotachygraphe::class);

        $data = $request->validate([
            'marque' => ['required', 'string', 'max:50'],
            'type_modele' => ['nullable', 'string', 'max:50'],
            'numero_serie' => ['required', 'string', 'max:50'],
            'annee_fabrication' => ['nullable', 'integer', 'min:1970', 'max:2100'],
            'numero_homologation' => ['nullable', 'string', 'max:50'],
            'v_max' => ['nullable', 'integer'],
            'voltage' => ['nullable', 'in:12V,24V'],
            'circonference_installee' => ['nullable', 'numeric'],
            'circonference_corrigee' => ['nullable', 'numeric'],
            'coefficient_w_installe' => ['nullable', 'numeric'],
            'coefficient_w_corrige' => ['nullable', 'numeric'],
            'constante_k_installe' => ['nullable', 'numeric'],
            'constante_k_corrige' => ['nullable', 'numeric'],
            'date_installation' => ['nullable', 'date'],
            'date_dernier_controle' => ['nullable', 'date'],
        ]);

        $data['created_by'] = $request->user()->id;
        $tachy = Chronotachygraphe::query()->create($data);

        return new ChronotachygrapheResource($tachy);
    }

    public function show(Chronotachygraphe $chronotachygraphe): ChronotachygrapheResource
    {
        $this->authorize('view', $chronotachygraphe);

        return new ChronotachygrapheResource($chronotachygraphe);
    }

    public function update(Request $request, Chronotachygraphe $chronotachygraphe): ChronotachygrapheResource
    {
        $this->authorize('update', $chronotachygraphe);

        $data = $request->validate([
            'marque' => ['sometimes', 'string', 'max:50'],
            'type_modele' => ['nullable', 'string', 'max:50'],
            'numero_serie' => ['sometimes', 'string', 'max:50'],
            'annee_fabrication' => ['nullable', 'integer', 'min:1970', 'max:2100'],
            'numero_homologation' => ['nullable', 'string', 'max:50'],
            'v_max' => ['nullable', 'integer'],
            'voltage' => ['nullable', 'in:12V,24V'],
            'circonference_installee' => ['nullable', 'numeric'],
            'circonference_corrigee' => ['nullable', 'numeric'],
            'coefficient_w_installe' => ['nullable', 'numeric'],
            'coefficient_w_corrige' => ['nullable', 'numeric'],
            'constante_k_installe' => ['nullable', 'numeric'],
            'constante_k_corrige' => ['nullable', 'numeric'],
            'date_installation' => ['nullable', 'date'],
            'date_dernier_controle' => ['nullable', 'date'],
        ]);

        $chronotachygraphe->update($data);

        return new ChronotachygrapheResource($chronotachygraphe->fresh());
    }

    public function destroy(Chronotachygraphe $chronotachygraphe): \Illuminate\Http\JsonResponse
    {
        $this->authorize('delete', $chronotachygraphe);

        $chronotachygraphe->delete();

        return response()->json(['message' => 'Chronotachygraphe supprimé.']);
    }
}
