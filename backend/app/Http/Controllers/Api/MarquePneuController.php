<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MarquePneu;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MarquePneuController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', MarquePneu::class);

        $query = MarquePneu::query()->orderBy('ordre')->orderBy('libelle');

        if ($request->has('actif')) {
            $query->where('actif', $request->boolean('actif'));
        } elseif ($request->boolean('actif_only')) {
            $query->where('actif', true);
        }

        return response()->json($query->get());
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorize('create', MarquePneu::class);

        $data = $request->validate([
            'libelle' => ['required', 'string', 'max:50', 'unique:marques_pneu,libelle'],
            'ordre' => ['sometimes', 'integer', 'min:0', 'max:65535'],
            'actif' => ['sometimes', 'boolean'],
        ]);

        if (! array_key_exists('ordre', $data)) {
            $data['ordre'] = (int) (MarquePneu::query()->max('ordre') ?? 0) + 1;
        }

        $data['created_by'] = $request->user()->id;
        $row = MarquePneu::query()->create($data);

        return response()->json($row, 201);
    }

    public function show(Request $request, MarquePneu $marquePneu): JsonResponse
    {
        $this->authorize('view', $marquePneu);

        return response()->json($marquePneu);
    }

    public function update(Request $request, MarquePneu $marquePneu): JsonResponse
    {
        $this->authorize('update', $marquePneu);

        $data = $request->validate([
            'libelle' => [
                'sometimes',
                'string',
                'max:50',
                Rule::unique('marques_pneu', 'libelle')->ignore($marquePneu->id),
            ],
            'ordre' => ['sometimes', 'integer', 'min:0', 'max:65535'],
            'actif' => ['sometimes', 'boolean'],
        ]);

        $marquePneu->update($data);

        return response()->json($marquePneu->fresh());
    }

    public function destroy(Request $request, MarquePneu $marquePneu): JsonResponse
    {
        $this->authorize('delete', $marquePneu);

        $marquePneu->delete();

        return response()->json(['message' => 'Marque pneu supprimée.']);
    }

    public function reorder(Request $request): JsonResponse
    {
        $this->authorize('reorder', MarquePneu::class);

        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:marques_pneu,id'],
        ]);

        foreach (array_values($data['ids']) as $index => $id) {
            MarquePneu::query()->whereKey($id)->update(['ordre' => $index + 1]);
        }

        return response()->json(['message' => 'Ordre mis à jour.']);
    }
}
