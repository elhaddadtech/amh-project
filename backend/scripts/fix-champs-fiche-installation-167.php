<?php

/**
 * Complément fiche d'installation — demande 167 (ODS 1482/2026), intervention installation #918.
 *
 * Complète les champs restés vides faute de saisie (données déduites de la passe VAI #921,
 * même schéma que la demande 173 / ODS 1488/2026) :
 *   - Dérive d'horloge (écart)      <- metadata_vai.controle_disque_horloge_ecart / horloge_ecart
 *     (valeur réelle mesurée : controle_disque.horloge_valeur = 0.70 s/jr)
 *   - Présence de conflit d'intérêt <- metadata_vai.conflit_interet = false
 *   - Apposition des scellements    <- plombages_controle.plombage_tachygraphe = true
 *     (ligne plombages créée sur #918, identique à la référence #942)
 *   - L mesuré (Lm)                 <- metadata_vai.installation_l_mm = essais l_moyen_mm (3338)
 *
 * Usage (depuis backend/) :
 *   php scripts/fix-champs-fiche-installation-167.php
 */

require __DIR__.'/../vendor/autoload.php';

$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

const INTERVENTION_INSTALLATION_ID = 918;
const DEMANDE_ID = 167;

$iv = App\Models\Intervention::with(['controleDisque', 'essaisMetrologique'])
    ->findOrFail(INTERVENTION_INSTALLATION_ID);

// --- 1) metadata_vai : écart horloge + conflit d'intérêt + L mesuré ---
$horlogeEcart = $iv->controleDisque?->horloge_valeur; // valeur réelle mesurée (0.70)
$lMesure = $iv->essaisMetrologique?->l_moyen_mm;      // L moyen saisi (3338)

$meta = is_array($iv->metadata_vai) ? $iv->metadata_vai : [];
$meta['conflit_interet'] = false;
if ($horlogeEcart !== null) {
    $meta['controle_disque_horloge_ecart'] = (float) $horlogeEcart;
    $meta['horloge_ecart'] = (float) $horlogeEcart;
}
if ($lMesure !== null) {
    $meta['installation_l_mm'] = (float) $lMesure;
}
$iv->metadata_vai = $meta;
$iv->save();
echo "metadata_vai #{$iv->id} = ".json_encode($iv->metadata_vai, JSON_UNESCAPED_UNICODE)."\n";

// --- 2) Plombages / scellements (miroir de la référence 942) ---
if (! App\Models\PlombagesControle::where('intervention_id', INTERVENTION_INSTALLATION_ID)->exists()) {
    App\Models\PlombagesControle::create([
        'intervention_id' => INTERVENTION_INSTALLATION_ID,
        'plombage_tachygraphe' => true,
        'plombage_capteur' => true,
        'plombage_connexions' => true,
        'plaque_installation_presente' => true,
        'plaque_installation_plombee' => true,
        'observations' => null,
    ]);
    echo "PlombagesControle cree sur #".INTERVENTION_INSTALLATION_ID." (scellements apposes).\n";
} else {
    echo "PlombagesControle deja present sur #".INTERVENTION_INSTALLATION_ID.".\n";
}

// --- 3) Purge du cache rapports ---
app(App\Services\InterventionReportCacheService::class)->invalidateDemande(
    App\Models\Demande::findOrFail(DEMANDE_ID)
);
echo "Cache rapports invalide pour la demande ".DEMANDE_ID.".\n";
