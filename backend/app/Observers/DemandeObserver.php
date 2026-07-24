<?php

namespace App\Observers;

use App\Jobs\WarmDemandeInterventionReportsJob;
use App\Models\Demande;

class DemandeObserver
{
    public function updated(Demande $demande): void
    {
        if ($demande->wasChanged('statut') && $demande->statut === 'validee') {
            WarmDemandeInterventionReportsJob::dispatch($demande->id)->afterResponse();
        }
    }
}
