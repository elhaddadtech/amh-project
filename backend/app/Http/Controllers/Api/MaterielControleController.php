<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MaterielControle;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MaterielControleController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', MaterielControle::class);

        $query = MaterielControle::query()->orderBy('code_amh');

        if ($request->has('actif')) {
            $query->where('actif', $request->boolean('actif'));
        } elseif ($request->boolean('actif_only')) {
            $query->where('actif', true);
        }

        return response()->json($query->get());
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorize('create', MaterielControle::class);

        $data = $request->validate([
            'code_amh' => ['required', 'string', 'max:10', 'unique:materiels_controle,code_amh'],
            'designation' => ['required', 'string', 'max:100'],
            'categorie' => ['nullable', 'string', 'max:50'],
            'actif' => ['sometimes', 'boolean'],
        ]);

        $data['created_by'] = $request->user()->id;
        $m = MaterielControle::query()->create($data);

        return response()->json($m, 201);
    }

    public function show(Request $request, MaterielControle $materielControle): JsonResponse
    {
        $this->authorize('view', $materielControle);

        return response()->json($materielControle);
    }

    public function update(Request $request, MaterielControle $materielControle): JsonResponse
    {
        $this->authorize('update', $materielControle);

        $data = $request->validate([
            'code_amh' => ['sometimes', 'string', 'max:10', 'unique:materiels_controle,code_amh,'.$materielControle->id],
            'designation' => ['sometimes', 'string', 'max:100'],
            'categorie' => ['nullable', 'string', 'max:50'],
            'actif' => ['sometimes', 'boolean'],
        ]);

        $materielControle->update($data);

        return response()->json($materielControle->fresh());
    }

    public function destroy(Request $request, MaterielControle $materielControle): JsonResponse
    {
        $this->authorize('delete', $materielControle);

        $materielControle->delete();

        return response()->json(['message' => 'Matériel supprimé.']);
    }
}
