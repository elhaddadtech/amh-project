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
            'type' => ['nullable', Rule::in(['refus', 'nok'])],
            'question_text' => ['required', 'string'],
            'type_reponse' => ['required', Rule::in(['ok_nok', 'valeur', 'texte', 'select'])],
            'options_select' => ['nullable', 'array'],
            'seuil_vai' => ['nullable', 'numeric'],
            'seuil_vp' => ['nullable', 'numeric'],
            'ordre' => ['nullable', 'integer', 'min:0'],
            'obligatoire' => ['boolean'],
            'actif' => ['boolean'],
        ]);

        $data['created_by'] = $request->user()->id;
        $data['type'] = $data['type'] ?? 'refus';

        return response()->json(QuestionControle::query()->create($data), 201);
    }

    public function update(Request $request, QuestionControle $question): JsonResponse
    {
        $this->authorize('update', $question);

        $data = $request->validate([
            'categorie' => ['sometimes', 'required', 'string', 'max:50'],
            'type' => ['nullable', Rule::in(['refus', 'nok'])],
            'question_text' => ['sometimes', 'required', 'string'],
            'type_reponse' => ['sometimes', 'required', Rule::in(['ok_nok', 'valeur', 'texte', 'select'])],
            'options_select' => ['nullable', 'array'],
            'seuil_vai' => ['nullable', 'numeric'],
            'seuil_vp' => ['nullable', 'numeric'],
            'ordre' => ['nullable', 'integer', 'min:0'],
            'obligatoire' => ['boolean'],
            'actif' => ['boolean'],
        ]);

        $question->update($data);

        return response()->json($question->fresh());
    }

    public function reorder(Request $request): JsonResponse
    {
        $this->authorize('update', QuestionControle::class);

        $data = $request->validate([
            'ids' => ['required', 'array'],
            'ids.*' => ['integer', 'exists:questions_controle,id'],
        ]);

        foreach (array_values($data['ids']) as $index => $id) {
            QuestionControle::query()->whereKey($id)->update(['ordre' => $index + 1]);
        }

        return response()->json(['ok' => true]);
    }

    public function destroy(QuestionControle $question): JsonResponse
    {
        $this->authorize('delete', $question);
        $question->delete();

        return response()->json(['message' => 'Question supprimée.']);
    }
}
