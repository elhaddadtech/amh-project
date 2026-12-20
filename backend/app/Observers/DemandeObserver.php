<?php

namespace App\Observers;

use App\Jobs\WarmDemandeInterventionReportsJob;
use App\Models\Demande;

class DemandeObserver
{
    public function created(Demande $demande): void
    {
        // Préchauffe l'ordre de service (données + PDF) dès la création : ouverture et impression instantanées.
        WarmDemandeInterventionReportsJob::dispatch($demande->id)->afterResponse();
    }

    public function updated(Demande $demande): void
    {
        if ($demande->wasChanged('statut')) {
            WarmDemandeInterventionReportsJob::dispatch($demande->id)->afterResponse();
        }
    }
}
