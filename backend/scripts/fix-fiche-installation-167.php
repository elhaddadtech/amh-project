<?php

/**
 * Réparation Fiche d'installation — demande 167 (N° demande 0167/2026, ODS 1482/2026).
 *
 * Contexte : après annulation de l'affectation par l'ADV, les interventions ont été purgées,
 * puis les saisies terrain ont été refaites sur l'intervention VAI #921 uniquement.
 * La Fiche d'installation lit exclusivement les interventions « installation » (#916-#918),
 * restées vides -> fiche vide.
 *
 * Ce script COPIE les données de #921 vers #918 (phase 3 « installation », celle retenue
 * par pickInstallationIntervention) sans toucher à #921 (la fiche VAI reste intacte).
 * Idempotent : si les données existent déjà sur #918, il ne fait rien.
 *
 * Usage (depuis le dossier backend/) :
 *   php scripts/fix-fiche-installation-167.php
 */

require __DIR__.'/../vendor/autoload.php';

$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

const DEMANDE_ID = 167;
const SOURCE_INTERVENTION_ID = 921; // VAI phase 3 — contient les saisies terrain
const CIBLE_INTERVENTION_ID = 918;  // installation phase 3 — utilisée par la fiche d'installation

$classes = [
    'App\Models\ConditionsPrealable' => 'conditions prealables',
    'App\Models\PlombagesControle' => 'plombages',
    'App\Models\ControleDisque' => 'controle disque',
    'App\Models\EssaisMetrologique' => 'essais metrologiques',
];

echo "=== Reparation demande ".DEMANDE_ID." : copie des saisies #".SOURCE_INTERVENTION_ID." -> #".CIBLE_INTERVENTION_ID." ===\n";

$cible = App\Models\Intervention::find(CIBLE_INTERVENTION_ID);
$source = App\Models\Intervention::find(SOURCE_INTERVENTION_ID);
if (! $cible || ! $source) {
    exit("Interventions introuvables (source=".($source ? 'ok' : 'ko').", cible=".($cible ? 'ok' : 'ko').").\n");
}
echo "Source #".$source->id." (type=".$source->type_intervention.", phase=".$source->phase.") -> Cible #".$cible->id." (type=".$cible->type_intervention.", phase=".$cible->phase.")\n";

foreach ($classes as $class => $label) {
    if (! class_exists($class)) {
        echo "[$label] classe introuvable : $class — ignore\n";
        continue;
    }

    if ($class::where('intervention_id', CIBLE_INTERVENTION_ID)->exists()) {
        echo "[$label] deja present sur #".CIBLE_INTERVENTION_ID." — rien a faire\n";
        continue;
    }

    $rows = $class::where('intervention_id', SOURCE_INTERVENTION_ID)->get();
    if ($rows->isEmpty()) {
        echo "[$label] aucune donnee sur #".SOURCE_INTERVENTION_ID."\n";
        continue;
    }

    foreach ($rows as $row) {
        $copy = $row->replicate();
        $copy->intervention_id = CIBLE_INTERVENTION_ID;
        $copy->save();
        echo "[$label] ligne #{$row->id} copiee -> nouvelle ligne #{$copy->id}\n";
    }
}

// Purge du cache des rapports (JSON + PDF) pour que la fiche soit recalculee.
app(App\Services\InterventionReportCacheService::class)->invalidateDemande(
    App\Models\Demande::findOrFail(DEMANDE_ID)
);
echo "Cache rapports invalide pour la demande ".DEMANDE_ID.".\n";

// Etat final
$iv = App\Models\Intervention::with(['conditionsPrealable', 'controleDisque', 'essaisMetrologique'])
    ->find(CIBLE_INTERVENTION_ID);

echo "\n=== Etat final intervention #".CIBLE_INTERVENTION_ID." ===\n";
echo 'conditions_prealables : '.($iv->conditionsPrealable ? 'OK (id '.$iv->conditionsPrealable->id.')' : 'ABSENT')."\n";
echo 'controle_disque       : '.($iv->controleDisque ? 'OK (id '.$iv->controleDisque->id.')' : 'ABSENT')."\n";
echo 'essais_metrologiques  : '.($iv->essaisMetrologique ? 'OK (id '.$iv->essaisMetrologique->id.')' : 'ABSENT')."\n";

if ($iv->conditionsPrealable) {
    echo '  pression_ag='.$iv->conditionsPrealable->pression_ag.', ptac_kg='.$iv->conditionsPrealable->ptac_kg.', marque_pneu='.$iv->conditionsPrealable->marque_pneu."\n";
}
if ($iv->controleDisque) {
    echo '  km_avant='.$iv->controleDisque->kilometrage_avant.', km_apres='.$iv->controleDisque->kilometrage_apres."\n";
}
if ($iv->essaisMetrologique) {
    echo '  L_moyen='.$iv->essaisMetrologique->l_moyen_mm.' mm, W_moyen='.$iv->essaisMetrologique->w_moyen.' imp/km, K='.$iv->essaisMetrologique->k_cor.' imp/km'."\n";
}

echo "\nTermine. Rouvrez la fiche d'installation (ou telechargez a nouveau le PDF) : les valeurs doivent s'afficher.\n";
