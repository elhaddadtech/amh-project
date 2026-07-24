<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ChronoMarque;
use App\Models\ChronoVMaxOption;
use App\Support\ApiCacheKeys;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;

class ChronoReferenceController extends Controller
{
    /**
     * Listes pour le wizard chronotachygraphe (marques, V max, types et homologations par marque).
     */
    public function index(): JsonResponse
    {
        $ttl = (int) env('CHRONO_REFERENCES_CACHE_TTL', 600);
        if ($ttl <= 0) {
            return response()->json($this->buildChronoReferencesPayload());
        }

        $payload = Cache::remember(ApiCacheKeys::CHRONO_REFERENCES_INDEX, $ttl, function () {
            return $this->buildChronoReferencesPayload();
        });

        return response()->json($payload);
    }

    private function buildChronoReferencesPayload(): array
    {
        $marquesRows = ChronoMarque::query()
            ->where('actif', true)
            ->with([
                'options' => fn ($q) => $q->where('actif', true)->orderBy('ordre')->orderBy('libelle'),
            ])
            ->orderBy('ordre')
            ->orderBy('libelle')
            ->get();

        $typesByMarque = [];
        $homologationsByMarque = [];
        foreach ($marquesRows as $m) {
            $typesByMarque[$m->libelle] = $m->options
                ->where('option_type', 'type_modele')
                ->pluck('libelle')
                ->values()
                ->all();
            $homologationsByMarque[$m->libelle] = $m->options
                ->where('option_type', 'numero_homologation')
                ->pluck('libelle')
                ->values()
                ->all();
        }

        $marques = $marquesRows->pluck('libelle')->values()->all();
        $vMax = ChronoVMaxOption::query()
            ->where('actif', true)
            ->orderBy('ordre')
            ->orderBy('valeur')
            ->pluck('valeur')
            ->values()
            ->all();

        return [
            'marques' => $marques,
            'v_max' => $vMax,
            'types_by_marque' => $typesByMarque,
            'homologations_by_marque' => $homologationsByMarque,
        ];
    }
}
