<?php

namespace App\Observers;

use App\Jobs\BackupDatabaseJob;
use App\Jobs\WarmDemandeInterventionReportsJob;
use App\Models\Demande;

class DemandeObserver
{
    public function created(Demande $demande): void
    {
        // Préchauffe l'ordre de service (données + PDF) dès la création : ouverture et impression instantanées.
        WarmDemandeInterventionReportsJob::dispatch($demande->id)->afterResponse();
        // Sauvegarde automatique de la base (DB uniquement) à la création.
        // afterCommit : le job part après validation de la transaction, sans bloquer la réponse.
        BackupDatabaseJob::dispatch($demande->numero_ordre_service)->afterCommit();
    }

    public function updated(Demande $demande): void
    {
        if ($demande->wasChanged('statut')) {
            WarmDemandeInterventionReportsJob::dispatch($demande->id)->afterResponse();
            // Sauvegarde automatique de la base (DB uniquement) à la validation/terminaison/rejet.
            if (in_array((string) $demande->statut, ['terminee_technicien', 'validee', 'rejetee'], true)) {
                BackupDatabaseJob::dispatch($demande->numero_ordre_service)->afterCommit();
            }
        }
    }
}
