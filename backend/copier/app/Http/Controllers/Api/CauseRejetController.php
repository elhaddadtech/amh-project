<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CauseRejet;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CauseRejetController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', CauseRejet::class);

        $query = CauseRejet::query()->orderBy('code');

        if ($request->boolean('actif_only')) {
            $query->where('actif', true);
        }

        return response()->json($query->get());
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorize('create', CauseRejet::class);

        $data = $request->validate([
            'code' => ['required', 'string', 'max:20', 'unique:causes_rejet,code'],
            'libelle' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string'],
            'actif' => ['sometimes', 'boolean'],
        ]);

        $data['created_by'] = $request->user()->id;
        $c = CauseRejet::query()->create($data);

        return response()->json($c, 201);
    }

    public function show(Request $request, CauseRejet $causeRejet): JsonResponse
    {
        $this->authorize('view', $causeRejet);

        return response()->json($causeRejet);
    }

    public function update(Request $request, CauseRejet $causeRejet): JsonResponse
    {
        $this->authorize('update', $causeRejet);

        $data = $request->validate([
            'code' => ['sometimes', 'string', 'max:20', 'unique:causes_rejet,code,'.$causeRejet->id],
            'libelle' => ['sometimes', 'string', 'max:100'],
            'description' => ['nullable', 'string'],
            'actif' => ['sometimes', 'boolean'],
        ]);

        $causeRejet->update($data);

        return response()->json($causeRejet->fresh());
    }

    public function destroy(Request $request, CauseRejet $causeRejet): JsonResponse
    {
        $this->authorize('delete', $causeRejet);

        $causeRejet->delete();

        return response()->json(['message' => 'Cause supprimée.']);
    }
}
