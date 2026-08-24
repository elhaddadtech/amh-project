<?php

/**
 * Réparation d'attribution des interventions — TOUTES les demandes.
 *
 * Problème : ensureInterventionPhases() crée les interventions dès la première affectation
 * avec le premier technicien, et technicien_id n'était jamais mis à jour quand le workflow
 * passait au rôle suivant. Ex. demande 171 : les interventions VAI réalisées par Aziz
 * (vérificateur) restaient attribuées à Ahmed (installateur).
 *
 * Règle de réparation (par demande) :
 *   - parcourir l'historique APRÈS la dernière purge de saisies (« saisies ... supprimées ») ;
 *   - le dernier utilisateur par rôle à avoir « Intervention terminée » identifie l'acteur :
 *       installateur -> interventions type « installation »
 *       verificateur -> interventions types « vai » / « vp » ;
 *   - corriger technicien_id uniquement si différent.
 *
 * Usage (depuis backend/) :
 *   php scripts/fix-attribution-interventions.php --dry   # simulation sans modification
 *   php scripts/fix-attribution-interventions.php         # application réelle
 */

require __DIR__.'/../vendor/autoload.php';

$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Demande;
use App\Models\HistoriqueDemande;
use App\Models\Intervention;
use App\Models\User;

$dryRun = in_array('--dry', $argv, true);
echo $dryRun ? "=== SIMULATION (aucune modification) ===\n" : "=== APPLICATION REELLE ===\n";

$stageTypes = [
    'installateur' => ['installation'],
    'verificateur' => ['vai', 'vp'],
];

$demandes = Demande::query()
    ->whereHas('interventions')
    ->with(['interventions:id,demande_id,type_intervention,technicien_id'])
    ->get(['id', 'numero_demande', 'numero_ordre_service']);

$changed = 0;
$scanned = 0;

foreach ($demandes as $demande) {
    $scanned++;

    // Acteurs reels : dernier « Intervention terminée » par role, APRES la derniere purge.
    $hist = HistoriqueDemande::query()
        ->where('demande_id', $demande->id)
        ->orderBy('id')
        ->get(['id', 'utilisateur_id', 'commentaire']);

    $purgeIndex = 0;
    foreach ($hist as $i => $h) {
        if (str_contains(mb_strtolower((string) $h->commentaire), 'supprimées')) {
            $purgeIndex = $i;
        }
    }

    $actors = []; // role => user_id
    foreach ($hist->slice($purgeIndex) as $h) {
        if (! str_contains((string) $h->commentaire, 'Intervention terminée')) {
            continue;
        }
        /** @var User|null $u */
        $u = User::find($h->utilisateur_id);
        if (! $u) {
            continue;
        }
        $role = strtolower((string) $u->role);
        if (isset($stageTypes[$role])) {
            $actors[$role] = (int) $u->id;
        }
    }

    foreach ($demande->interventions as $iv) {
        $type = strtolower((string) $iv->type_intervention);
        $stage = null;
        foreach ($stageTypes as $role => $types) {
            if (in_array($type, $types, true)) {
                $stage = $role;
                break;
            }
        }
        if ($stage === null || ! isset($actors[$stage])) {
            continue;
        }
        $expected = $actors[$stage];
        if ((int) $iv->technicien_id === $expected) {
            continue;
        }

        $oldUser = User::find($iv->technicien_id);
        $newUser = User::find($expected);
        echo sprintf(
            "[%s] intervention #%d (%s phase %d) : %s -> %s (%s)\n",
            $demande->numero_demande ?? ('#'.$demande->id),
            $iv->id,
            $iv->type_intervention,
            $iv->phase,
            $oldUser?->email ?? '?',
            $newUser?->email ?? '?',
            $newUser?->role ?? '?',
        );

        if (! $dryRun) {
            Intervention::query()->where('id', $iv->id)->update(['technicien_id' => $expected]);
        }
        $changed++;
    }
}

echo "\nDemandes scannees : {$scanned} — corrections ".($dryRun ? 'detectees' : 'appliquees')." : {$changed}\n";
