<?php

/**
 * Correction des demandes bloquées en « brouillon » après un renvoi pour signature client.
 * =====================================================================================
 *
 * CONTEXTE / CAUSE
 * ---------------
 * DemandeController::resetClientSignatureOnly() repassait une demande validee/rejetee
 * en statut « brouillon » lors d'un renvoi pour signature client. Après re-signature,
 * PublicSignatureController ne restaurait JAMAIS le statut d'origine :
 * la demande restait bloquée en brouillon -> colonnes N/A sur la liste des demandes,
 * documents (rapport/certificat/fiche) inaccessibles (garde statut !== 'validee').
 *
 * CORRECTIF CODE (déployé séparément)
 * -----------------------------------
 * - resetClientSignatureOnly mémorise désormais wizard_metadata.statut_avant_renvoi_signature ;
 * - PublicSignatureController restaure ce statut dès la re-signature du client.
 *
 * CE SCRIPT (rattrapage des données existantes)
 * ---------------------------------------------
 * Règles de réparation, par demande en statut 'brouillon' :
 *   1) CAS MÉTA  : client_signature_status='signee' ET validation_accord=true
 *                  ET statut_avant_renvoi_signature ∈ {validee, rejetee}
 *                  -> restaure EXACTEMENT ce statut d'origine.
 *   2) CAS LEGACY (demandes antérieures à la méta) :
 *                  client_signature_status='signee' ET validation_accord=true
 *                  ET une validation client existe EN BASE
 *                  ET numero_certificat renseigné
 *                  -> statut='validee'.
 *   Tout le reste est IGNORÉ (ex. brouillon légitime en attente de signature).
 *
 * Chaque correction est tracée dans historique_demandes.
 *
 * USAGE (depuis le dossier backend/) :
 *   php scripts/fix-statut-signature-renvoyee.php            # SIMULATION (aucune écriture)
 *   php scripts/fix-statut-signature-renvoyee.php --apply    # APPLICATION RÉELLE
 */

require __DIR__.'/../vendor/autoload.php';

$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Demande;
use App\Models\HistoriqueDemande;
use App\Models\Validation;
use Illuminate\Support\Facades\DB;

$dryRun = ! in_array('--apply', $argv, true);

echo "==============================================================\n";
echo $dryRun
    ? " MODE SIMULATION (aucune ecriture) — ajouter --apply pour appliquer\n"
    : " MODE APPLICATION REELLE\n";
echo "==============================================================\n\n";

$demandes = Demande::query()
    ->where('statut', 'brouillon')
    ->withTrashed()
    ->get(['id', 'numero_demande', 'numero_ordre_service', 'numero_certificat', 'wizard_metadata', 'date_acceptation_client', 'deleted_at']);

$scanned = $fixed = $skipped = 0;
$details = [];

foreach ($demandes as $demande) {
    $scanned++;
    $meta = is_array($demande->wizard_metadata) ? $demande->wizard_metadata : [];

    $signee = ($meta['client_signature_status'] ?? '') === 'signee';
    $accordRaw = $meta['validation_accord'] ?? null;
    $accordTrue = in_array($accordRaw, [true, 1, '1'], true);
    $hasClientValidation = Validation::query()
        ->where('demande_id', $demande->id)
        ->where('type_validation', 'client')
        ->exists();
    // Re-signature avérée : validation client en base OU date d'acceptation re-renseignée.
    $reSigned = $hasClientValidation || filled($demande->date_acceptation_client);

    $targetStatut = null;

    // CAS MÉTA : statut d'origine mémorisé par le flux corrigé (ou par une exécution passée).
    $avant = $meta['statut_avant_renvoi_signature'] ?? null;
    if ($signee && $accordTrue && in_array($avant, ['validee', 'rejetee'], true)) {
        $targetStatut = $avant;
        $motif = 'meta statut_avant_renvoi_signature';
    } elseif (
        // CAS LEGACY : pas de méta, mais tout indique une décision acceptée déjà signée.
        $signee && $accordTrue && $reSigned
        && filled($demande->numero_certificat)
    ) {
        $targetStatut = 'validee';
        $motif = 'cas legacy (signee + accord + certificat)';
    }

    if ($targetStatut === null) {
        $skipped++;
        $details[] = sprintf(
            '[%s] IGNOREE (signee=%s, accord=%s, reSignee=%s, avant=%s)',
            $demande->numero_demande ?? ('#'.$demande->id),
            var_export($signee, true),
            var_export($accordRaw, true),
            var_export($reSigned, true),
            var_export($avant, true),
        );
        continue;
    }

    echo sprintf(
        "[%s] (ODS %s) brouillon -> %s   (%s)\n",
        $demande->numero_demande ?? ('#'.$demande->id),
        $demande->numero_ordre_service ?? '—',
        $targetStatut,
        $motif,
    );

    if (! $dryRun) {
        DB::transaction(function () use ($demande, $targetStatut): void {
            Demande::query()
                ->where('id', $demande->id)
                ->update([
                    'statut' => $targetStatut,
                    'rejet_categorie' => null,
                ]);

            HistoriqueDemande::query()->create([
                'demande_id' => $demande->id,
                'ancien_statut' => 'brouillon',
                'nouveau_statut' => $targetStatut,
                'utilisateur_id' => null,
                'commentaire' => 'Réparation script : statut '.$targetStatut.' restauré après renvoi signature client (signature signée, décision conservée).',
            ]);
        });
    }

    $fixed++;
}

foreach ($details as $line) {
    echo $line."\n";
}

echo "\n--------------------------------------------------------------\n";
echo "Demandes brouillon scannees : {$scanned}\n";
echo "Corrections ".($dryRun ? 'detectees' : 'appliquees')."       : {$fixed}\n";
echo "Ignorees (etat legitime)     : {$skipped}\n";

if (! $dryRun && $fixed > 0) {
    echo "\nPense-bete : purger les caches applicatif si necessaire (php artisan optimize:clear).\n";
}

exit(0);
