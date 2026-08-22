<?php

/**
 * Réparation tableau « Tests d'activité » — Fiche d'installation demande 167 (ODS 1482/2026).
 *
 * La copie initiale avait repris la matrice complète du VAI (7 lignes verbeuses
 * « étape X/Y @ point test ... »). Pour une fiche INSTALLATEUR, seules 2 vitesses
 * s'affichent (même schéma que la demande 173 / ODS 1488/2026) :
 *   - Vitesse max au point cible (125 km/h, choisie à la création de la demande)
 *   - Conduite à 60 km/h
 *
 * Usage (depuis backend/) :
 *   php scripts/fix-tests-activite-167.php
 */

require __DIR__.'/../vendor/autoload.php';

$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

const INTERVENTION_INSTALLATION_ID = 918;

$disque = App\Models\ControleDisque::where('intervention_id', INTERVENTION_INSTALLATION_ID)->first();
if (! $disque) {
    exit("Aucun contrôle disque sur l'intervention ".INTERVENTION_INSTALLATION_ID.".\n");
}

// Vitesse max choisie à la création de la demande (chronotachygraphe v_max).
$demandeId = App\Models\Intervention::find(INTERVENTION_INSTALLATION_ID)->demande_id;
$vMax = App\Models\Demande::find($demandeId)?->chronotachygraphe?->v_max;
$cible = is_numeric($vMax) ? (int) $vMax : 125;

$disque->tests_activite = [
    [
        'cible' => (string) $cible,
        'duree' => null,
        'ecart' => 0,
        'vitesse' => $cible,
        'activite' => "Vitesse max — point {$cible} km/h",
        'conforme' => true,
        'test_type' => 'Vitesse max',
        'point_test' => (string) $cible,
        'matrix_slot' => 0,
        'vitesse_cible' => $cible,
        'vitesse_label' => "{$cible} km/h",
        'valeur_mesuree' => $cible,
    ],
    [
        'cible' => (string) $cible,
        'duree' => null,
        'ecart' => 0,
        'vitesse' => 60,
        'activite' => 'Conduite — point 60 km/h',
        'conforme' => true,
        'test_type' => 'Conduite',
        'point_test' => '60',
        'matrix_slot' => 1,
        'vitesse_cible' => $cible,
        'vitesse_label' => '60 km/h',
        'valeur_mesuree' => 60,
    ],
];
$disque->save();

echo "tests_activite mis a jour sur controle_disque #{$disque->id} (intervention ".INTERVENTION_INSTALLATION_ID.") :\n";
echo json_encode($disque->fresh()->tests_activite, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)."\n";

app(App\Services\InterventionReportCacheService::class)->invalidateDemande(
    App\Models\Demande::findOrFail($demandeId)
);
echo "Cache rapports invalide pour la demande {$demandeId}.\n";
