{{--
    Repli métrologique — lit dans la demande les valeurs qui pourraient manquer
    au gabarit (w, l, k, dimensions des roues, n° de série, instrument).

    Les contrôleurs d'une version antérieure ne fournissaient pas ces clés : le
    document affichait alors des cellules VIDES. Ce fragment les relit dans la
    demande (mesures des interventions, conditions préalables, instrument) et
    renvoie un tableau JSON, utilisé par les gabarits.

    Sortie : JSON (tableau) — aucune écriture HTML.
--}}
@php
    $amhFb = [];

    $amhDemande = request()->route('demande');
    if (! $amhDemande instanceof \App\Models\Demande) {
        $amhDemande = (is_numeric($amhDemande) && $amhDemande !== null)
            ? \App\Models\Demande::find((int) $amhDemande)
            : null;
    }

    if ($amhDemande) {
        try {
            $amhMeta = $amhDemande->wizard_metadata;
            $amhMeta = is_array($amhMeta) ? $amhMeta : [];
            $amhMc = is_array($amhMeta['chronotachygraphe'] ?? null) ? $amhMeta['chronotachygraphe'] : [];

            $amhRows = \App\Models\Intervention::query()
                ->where('demande_id', $amhDemande->id)
                ->orderByDesc('phase')
                ->orderByDesc('id')
                ->get();

            $amhInstall = $amhRows->first(fn ($iv) => ($iv->type_intervention ?? '') === 'installation');
            $amhRapport = $amhRows->first(fn ($iv) => in_array(($iv->type_intervention ?? ''), ['rapport', 'vai'], true));

            $amhEmIns = $amhInstall?->essaisMetrologique;
            $amhEmRap = $amhRapport?->essaisMetrologique;

            $amhW = $amhEmIns?->w_moyen ?? $amhEmIns?->w_cor ?? $amhEmIns?->w_ins
                ?? $amhEmRap?->w_moyen ?? $amhEmRap?->w_cor ?? $amhEmRap?->w_ins;
            $amhL = $amhEmIns?->l_cor_mm ?? $amhEmIns?->l_moyen_mm ?? $amhEmIns?->l_ins_mm
                ?? $amhEmRap?->l_cor_mm ?? $amhEmRap?->l_moyen_mm ?? $amhEmRap?->l_ins_mm;
            $amhK = $amhEmIns?->k_cor ?? $amhEmIns?->k_ins
                ?? $amhEmRap?->k_cor ?? $amhEmRap?->k_ins;

            $amhCp = $amhRapport?->conditionsPrealable ?? $amhInstall?->conditionsPrealable;
            $amhCh = $amhDemande->chronotachygraphe;

            $amhFb = [
                'coefficient_w' => $amhW !== null ? (string) $amhW : null,
                'circonference_l_mm' => $amhL !== null ? (string) $amhL : null,
                'constante_k' => $amhK !== null ? (string) $amhK : null,
                'pneus_dimensions' => $amhCp?->reference_pneu ?: null,
                'numero_serie' => $amhCh?->numero_serie ?: ($amhMc['numero_serie'] ?? null),
                'v_max' => $amhCh?->v_max ?? ($amhMc['v_max'] ?? null),
                'v_max_kmh' => $amhCh?->v_max ?? ($amhMc['v_max'] ?? null),
                'marque' => $amhCh?->marque ?: ($amhMc['marque'] ?? null),
                'type_modele' => $amhCh?->type_modele ?: ($amhMc['type_modele'] ?? ($amhMc['type'] ?? null)),
                'annee_fabrication' => $amhCh?->annee_fabrication ?: ($amhMc['annee_fabrication'] ?? null),
                'numero_homologation' => $amhCh?->numero_homologation ?: ($amhMc['numero_homologation'] ?? null),
            ];
        } catch (\Throwable $e) {
            $amhFb = [];
        }
    }

    echo json_encode($amhFb, JSON_UNESCAPED_UNICODE);
@endphp
