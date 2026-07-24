<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\WorkflowConfig;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class WorkflowConfigController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', WorkflowConfig::class);

        $query = WorkflowConfig::query()->with('demandeType')->orderBy('type_demande_id')->orderBy('ordre');

        if ($request->filled('type_demande_id')) {
            $query->where('type_demande_id', (int) $request->query('type_demande_id'));
        }

        return response()->json($query->get());
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorize('create', WorkflowConfig::class);

        $data = $request->validate([
            'type_demande_id' => ['required', 'exists:demande_types,id'],
            'sequence_role' => ['required', 'string', 'max:20', Rule::in([
                'admin', 'dv', 'verificateur', 'installateur', 'rts', 'sous_rts', 'rc', 'dr', 'rq',
            ])],
            'ordre' => ['sometimes', 'integer', 'min:0'],
            'est_final' => ['sometimes', 'boolean'],
            'delai_heures' => ['nullable', 'integer', 'min:0'],
        ]);

        if (! isset($data['ordre'])) {
            $max = (int) WorkflowConfig::query()
                ->where('type_demande_id', $data['type_demande_id'])
                ->max('ordre');
            $data['ordre'] = $max + 1;
        }

        $data['created_by'] = $request->user()->id;
        $row = WorkflowConfig::query()->create($data);
        $row->load('demandeType');

        return response()->json($row, 201);
    }

    public function show(Request $request, WorkflowConfig $workflowConfig): JsonResponse
    {
        $this->authorize('view', $workflowConfig);

        $workflowConfig->load('demandeType');

        return response()->json($workflowConfig);
    }

    public function update(Request $request, WorkflowConfig $workflowConfig): JsonResponse
    {
        $this->authorize('update', $workflowConfig);

        $data = $request->validate([
            'sequence_role' => ['sometimes', 'string', 'max:20', Rule::in([
                'admin', 'dv', 'verificateur', 'installateur', 'rts', 'sous_rts', 'rc', 'dr', 'rq',
            ])],
            'ordre' => ['sometimes', 'integer', 'min:0'],
            'est_final' => ['sometimes', 'boolean'],
            'delai_heures' => ['nullable', 'integer', 'min:0'],
        ]);

        $workflowConfig->update($data);
        $workflowConfig->load('demandeType');

        return response()->json($workflowConfig->fresh());
    }

    public function destroy(Request $request, WorkflowConfig $workflowConfig): JsonResponse
    {
        $this->authorize('delete', $workflowConfig);

        $workflowConfig->delete();

        return response()->json(['message' => 'Étape supprimée.']);
    }

    public function reorder(Request $request): JsonResponse
    {
        $this->authorize('reorder', WorkflowConfig::class);

        $data = $request->validate([
            'type_demande_id' => ['required', 'exists:demande_types,id'],
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:workflow_configs,id'],
        ]);

        foreach (array_values($data['ids']) as $index => $id) {
            WorkflowConfig::query()
                ->whereKey($id)
                ->where('type_demande_id', $data['type_demande_id'])
                ->update(['ordre' => $index]);
        }

        return response()->json(['message' => 'Ordre mis à jour.']);
    }
}
