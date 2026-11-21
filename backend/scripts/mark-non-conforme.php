<?php

/**
 * Marquer une demande NON CONFORME, quel que soit son état actuel
 * (même déjà validée par le RTC, terminée par les techniciens, etc.).
 *
 * Le statut antérieur est préservé pour la traçabilité :
 *   - un HistoriqueDemande est créé (visible sur la page /historique) ;
 *   - un RejetDemande est créé (utilisé par le rapport « demande rejetée ») ;
 *   - aucune suppression (soft ou non) n'est effectuée.
 *
 * Usage (depuis backend/) :
 *   php scripts/mark-non-conforme.php "<N° ODS>" "motif"
 * Exemple :
 *   php scripts/mark-non-conforme.php "2026-0123" "Non-conformité constatée lors du contrôle"
 */

require __DIR__.'/../vendor/autoload.php';

$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Demande;
use App\Models\RejetDemande;
use App\Models\HistoriqueDemande;
use App\Models\User;

$ods   = trim((string) ($argv[1] ?? ''));
$motif = trim((string) ($argv[2] ?? ''));

if ($ods === '' || $motif === '') {
    fwrite(STDERR, "Usage: php scripts/mark-non-conforme.php \"<N° ODS>\" \"motif\"\n");
    exit(1);
}

DB::transaction(function () use ($ods, $motif) {
    // Accepte N° ODS (numero_ordre_service) OU N° de demande (numero_demande), selon ce que l'utilisateur fournit.
    $demande = Demande::where('numero_ordre_service', $ods)
        ->orWhere('numero_demande', $ods)
        ->first();

    $field = $demande !== null
        ? ($demande->numero_ordre_service === $ods ? 'numero_ordre_service (ODS)' : 'numero_demande (N° demande)')
        : '';

    if (! $demande) {
        echo "❌ Aucune demande trouvée pour [{$ods}] (ni en ODS ni en N° demande).\n";

        return;
    }

    if ($demande->statut === 'rejetee' && $demande->rejet_categorie === 'non_conforme') {
        echo "⚠️  Demande id={$demande->id} déjà en rejet non-conforme.\n";

        return;
    }

    $oldStatut = $demande->statut;

    // Compte super admin pour la traçabilité (auteur de la trace), par rôle :
    // son adresse réelle n'est pas stockée dans la table users.
    $admin = User::where('role', 'super_admin')->first()
        ?? User::where('role', 'admin')->first();
    if (! $admin) {
        echo "❌ Aucun compte admin trouvé pour la trace.\n";

        return;
    }

    // 1) Forcer le rejet non-conforme, quel que soit l'état
    $demande->statut              = 'rejetee';
    $demande->rejet_categorie     = 'non_conforme';
    $demande->assigned_to         = null;
    $demande->date_fin_traitement = now();
    $demande->save();

    // 2) Enregistrement du rejet (traçable / rapport demande rejetée)
    RejetDemande::query()->create([
        'demande_id'              => $demande->id,
        'workflow_affectation_id' => null,
        'cause_id'                => null,
        'description'             => $motif,
        'commentaire_rejeteur'    => 'Non-conformité forcée (admin '.$admin->email.')',
        'peut_etre_ressoumis'     => false,
        'rejete_par'              => $admin->id,
    ]);

    // 3) Trace historique visible sur la page /historique
    HistoriqueDemande::query()->create([
        'demande_id'     => $demande->id,
        'ancien_statut'  => $oldStatut,
        'nouveau_statut' => 'rejetee',
        'utilisateur_id' => $admin->id,
        'commentaire'    => 'Marquée NON CONFORME ('.$motif.'). Statut antérieur préservé : '.$oldStatut,
    ]);

    echo "✅ id={$demande->id} correspondance={$field} (valeur saisie: {$ods})\n";
    echo "   N° demande    : {$demande->numero_demande}\n";
    echo "   ODS           : {$demande->numero_ordre_service}\n";
    echo "   Ancien statut : {$oldStatut}\n";
    echo "   Nouveau statut: rejetee (non_conforme)\n";
    echo "   Motif         : {$motif}\n";
    echo "   Trace (admin) : {$admin->email}\n";
});

echo "Fin du script.\n";
