<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ChronoMarque;
use App\Models\ChronoMarqueOption;
use App\Models\ChronoVMaxOption;
use App\Support\ApiCacheKeys;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;

class AdminChronoReferenceController extends Controller
{
    private function assertAdmin(Request $request): void
    {
        abort_unless($request->user() && $request->user()->active && $request->user()->hasRole('admin'), 403);
    }

    /**
     * Arborescence complète (y compris entrées désactivées) pour l’écran Paramètres.
     */
    public function manage(Request $request): JsonResponse
    {
        $this->assertAdmin($request);

        $marques = ChronoMarque::query()
            ->with(['options' => fn ($q) => $q->orderBy('option_type')->orderBy('ordre')->orderBy('libelle')])
            ->orderBy('ordre')
            ->orderBy('libelle')
            ->get()
            ->map(fn (ChronoMarque $m) => [
                'id' => $m->id,
                'libelle' => $m->libelle,
                'ordre' => $m->ordre,
                'actif' => (bool) $m->actif,
                'types' => $m->options->where('option_type', 'type_modele')->values()->map(fn ($o) => $this->optionPayload($o)),
                'homologations' => $m->options->where('option_type', 'numero_homologation')->values()->map(fn ($o) => $this->optionPayload($o)),
            ]);

        $vMax = ChronoVMaxOption::query()
            ->orderBy('ordre')
            ->orderBy('valeur')
            ->get()
            ->map(fn (ChronoVMaxOption $v) => [
                'id' => $v->id,
                'valeur' => $v->valeur,
                'ordre' => $v->ordre,
                'actif' => (bool) $v->actif,
            ]);

        return response()->json([
            'marques' => $marques,
            'v_max_options' => $vMax,
        ]);
    }

    public function storeMarque(Request $request): JsonResponse
    {
        $this->assertAdmin($request);

        $data = $request->validate([
            'libelle' => ['required', 'string', 'max:80', 'unique:chrono_marques,libelle'],
            'ordre' => ['sometimes', 'integer', 'min:0', 'max:65535'],
            'actif' => ['sometimes', 'boolean'],
        ]);

        if (! isset($data['ordre'])) {
            $data['ordre'] = (int) (ChronoMarque::query()->max('ordre') ?? 0) + 1;
        }
        $data['actif'] = $data['actif'] ?? true;

        $m = ChronoMarque::query()->create($data);

        $this->forgetChronoPublicCache();

        return response()->json($m, 201);
    }

    public function updateMarque(Request $request, ChronoMarque $chrono_marque): JsonResponse
    {
        $this->assertAdmin($request);

        $data = $request->validate([
            'libelle' => ['sometimes', 'string', 'max:80', Rule::unique('chrono_marques', 'libelle')->ignore($chrono_marque->id)],
            'ordre' => ['sometimes', 'integer', 'min:0', 'max:65535'],
            'actif' => ['sometimes', 'boolean'],
        ]);

        $chrono_marque->update($data);

        $this->forgetChronoPublicCache();

        return response()->json($chrono_marque->fresh());
    }

    public function destroyMarque(Request $request, ChronoMarque $chrono_marque): JsonResponse
    {
        $this->assertAdmin($request);
        $chrono_marque->delete();

        $this->forgetChronoPublicCache();

        return response()->json(null, 204);
    }

    public function storeOption(Request $request): JsonResponse
    {
        $this->assertAdmin($request);

        $data = $request->validate([
            'chrono_marque_id' => ['required', 'integer', 'exists:chrono_marques,id'],
            'option_type' => ['required', Rule::in(['type_modele', 'numero_homologation'])],
            'libelle' => [
                'required',
                'string',
                'max:120',
                Rule::unique('chrono_marque_options', 'libelle')->where(
                    fn ($q) => $q
                        ->where('chrono_marque_id', (int) $request->input('chrono_marque_id'))
                        ->where('option_type', $request->input('option_type')),
                ),
            ],
            'ordre' => ['sometimes', 'integer', 'min:0', 'max:65535'],
            'actif' => ['sometimes', 'boolean'],
        ]);

        $data['actif'] = $data['actif'] ?? true;
        if (! isset($data['ordre'])) {
            $data['ordre'] = (int) (ChronoMarqueOption::query()
                ->where('chrono_marque_id', $data['chrono_marque_id'])
                ->where('option_type', $data['option_type'])
                ->max('ordre') ?? 0) + 1;
        }

        $o = ChronoMarqueOption::query()->create($data);

        $this->forgetChronoPublicCache();

        return response()->json($o, 201);
    }

    public function updateOption(Request $request, ChronoMarqueOption $chrono_marque_option): JsonResponse
    {
        $this->assertAdmin($request);

        $typeForUnique = $request->filled('option_type')
            ? $request->input('option_type')
            : $chrono_marque_option->option_type;

        $data = $request->validate([
            'option_type' => ['sometimes', Rule::in(['type_modele', 'numero_homologation'])],
            'libelle' => [
                'sometimes',
                'string',
                'max:120',
                Rule::unique('chrono_marque_options', 'libelle')
                    ->where(
                        fn ($q) => $q
                            ->where('chrono_marque_id', $chrono_marque_option->chrono_marque_id)
                            ->where('option_type', $typeForUnique),
                    )
                    ->ignore($chrono_marque_option->id),
            ],
            'ordre' => ['sometimes', 'integer', 'min:0', 'max:65535'],
            'actif' => ['sometimes', 'boolean'],
        ]);

        $chrono_marque_option->update($data);

        $this->forgetChronoPublicCache();

        return response()->json($chrono_marque_option->fresh());
    }

    public function destroyOption(Request $request, ChronoMarqueOption $chrono_marque_option): JsonResponse
    {
        $this->assertAdmin($request);
        $chrono_marque_option->delete();

        $this->forgetChronoPublicCache();

        return response()->json(null, 204);
    }

    public function storeVmax(Request $request): JsonResponse
    {
        $this->assertAdmin($request);

        $data = $request->validate([
            'valeur' => ['required', 'integer', 'min:1', 'max:500', 'unique:chrono_v_max_options,valeur'],
            'ordre' => ['sometimes', 'integer', 'min:0', 'max:65535'],
            'actif' => ['sometimes', 'boolean'],
        ]);

        $data['actif'] = $data['actif'] ?? true;
        if (! isset($data['ordre'])) {
            $data['ordre'] = (int) (ChronoVMaxOption::query()->max('ordre') ?? 0) + 1;
        }

        $v = ChronoVMaxOption::query()->create($data);

        $this->forgetChronoPublicCache();

        return response()->json($v, 201);
    }

    public function updateVmax(Request $request, ChronoVMaxOption $chrono_v_max_option): JsonResponse
    {
        $this->assertAdmin($request);

        $data = $request->validate([
            'valeur' => ['sometimes', 'integer', 'min:1', 'max:500', Rule::unique('chrono_v_max_options', 'valeur')->ignore($chrono_v_max_option->id)],
            'ordre' => ['sometimes', 'integer', 'min:0', 'max:65535'],
            'actif' => ['sometimes', 'boolean'],
        ]);

        $chrono_v_max_option->update($data);

        $this->forgetChronoPublicCache();

        return response()->json($chrono_v_max_option->fresh());
    }

    public function destroyVmax(Request $request, ChronoVMaxOption $chrono_v_max_option): JsonResponse
    {
        $this->assertAdmin($request);
        $chrono_v_max_option->delete();

        $this->forgetChronoPublicCache();

        return response()->json(null, 204);
    }

    public function reorderMarques(Request $request): JsonResponse
    {
        $this->assertAdmin($request);

        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:chrono_marques,id'],
        ]);

        foreach (array_values($data['ids']) as $index => $id) {
            ChronoMarque::query()->whereKey($id)->update(['ordre' => $index + 1]);
        }

        $this->forgetChronoPublicCache();

        return response()->json(['message' => 'Ordre mis à jour.']);
    }

    public function reorderOptions(Request $request): JsonResponse
    {
        $this->assertAdmin($request);

        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:chrono_marque_options,id'],
        ]);

        foreach (array_values($data['ids']) as $index => $id) {
            ChronoMarqueOption::query()->whereKey($id)->update(['ordre' => $index + 1]);
        }

        $this->forgetChronoPublicCache();

        return response()->json(['message' => 'Ordre mis à jour.']);
    }

    public function reorderVmax(Request $request): JsonResponse
    {
        $this->assertAdmin($request);

        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:chrono_v_max_options,id'],
        ]);

        foreach (array_values($data['ids']) as $index => $id) {
            ChronoVMaxOption::query()->whereKey($id)->update(['ordre' => $index + 1]);
        }

        $this->forgetChronoPublicCache();

        return response()->json(['message' => 'Ordre mis à jour.']);
    }

    private function forgetChronoPublicCache(): void
    {
        Cache::forget(ApiCacheKeys::CHRONO_REFERENCES_INDEX);
    }

    private function optionPayload(ChronoMarqueOption $o): array
    {
        return [
            'id' => $o->id,
            'chrono_marque_id' => $o->chrono_marque_id,
            'option_type' => $o->option_type,
            'libelle' => $o->libelle,
            'ordre' => $o->ordre,
            'actif' => (bool) $o->actif,
        ];
    }
}
