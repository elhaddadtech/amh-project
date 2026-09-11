<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\QuestionControle;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class QuestionControleController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', QuestionControle::class);

        $query = QuestionControle::query()->orderBy('ordre')->orderBy('id');

        if ($request->filled('categorie')) {
            $query->where('categorie', $request->query('categorie'));
        }

        if ($request->has('actif')) {
            $query->where('actif', $request->boolean('actif'));
        }

        return response()->json($query->get());
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorize('create', QuestionControle::class);

        $data = $request->validate([
            'categorie' => ['required', 'string', 'max:50'],
            'question_text' => ['required', 'string'],
            'type_reponse' => ['required', Rule::in(['ok_nok', 'valeur', 'texte', 'select'])],
            'options_select' => ['nullable', 'array'],
            'seuil_vai' => ['nullable', 'numeric'],
            'seuil_vp' => ['nullable', 'numeric'],
            'ordre' => ['sometimes', 'integer', 'min:0'],
            'obligatoire' => ['sometimes', 'boolean'],
            'actif' => ['sometimes', 'boolean'],
        ]);

        $data['created_by'] = $request->user()->id;
        if (! isset($data['ordre'])) {
            $data['ordre'] = (int) (QuestionControle::query()->where('categorie', $data['categorie'])->max('ordre') ?? 0) + 1;
        }

        $q = QuestionControle::query()->create($data);

        return response()->json($q, 201);
    }

    public function show(Request $request, QuestionControle $question): JsonResponse
    {
        $this->authorize('view', $question);

        return response()->json($question);
    }

    public function update(Request $request, QuestionControle $question): JsonResponse
    {
        $this->authorize('update', $question);

        $data = $request->validate([
            'categorie' => ['sometimes', 'string', 'max:50'],
            'question_text' => ['sometimes', 'string'],
            'type_reponse' => ['sometimes', Rule::in(['ok_nok', 'valeur', 'texte', 'select'])],
            'options_select' => ['nullable', 'array'],
            'seuil_vai' => ['nullable', 'numeric'],
            'seuil_vp' => ['nullable', 'numeric'],
            'ordre' => ['sometimes', 'integer', 'min:0'],
            'obligatoire' => ['sometimes', 'boolean'],
            'actif' => ['sometimes', 'boolean'],
        ]);

        $question->update($data);

        return response()->json($question->fresh());
    }

    public function destroy(Request $request, QuestionControle $question): JsonResponse
    {
        $this->authorize('delete', $question);

        $question->delete();

        return response()->json(['message' => 'Question supprimée.']);
    }

    public function reorder(Request $request): JsonResponse
    {
        $this->authorize('reorder', QuestionControle::class);

        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:questions_controle,id'],
        ]);

        foreach (array_values($data['ids']) as $index => $id) {
            QuestionControle::query()->whereKey($id)->update(['ordre' => $index + 1]);
        }

        return response()->json(['message' => 'Ordre mis à jour.']);
    }
}
