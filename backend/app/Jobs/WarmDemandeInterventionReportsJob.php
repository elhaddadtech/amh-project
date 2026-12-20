<?php

namespace App\Jobs;

use App\Http\Controllers\Api\DemandeController;
use App\Models\Demande;
use App\Services\InterventionReportCacheService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class WarmDemandeInterventionReportsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 300;

    public function __construct(public int $demandeId) {}

    public function handle(InterventionReportCacheService $reportCacheService): void
    {
        $demande = Demande::query()->find($this->demandeId);
        if ($demande === null) {
            return;
        }

        // Ordre de service : disponible dès la création (pas seulement après validation).
        app(DemandeController::class)->warmOrdreServiceCache($demande);

        // Rapports terrain : uniquement une fois la demande validée.
        $reportCacheService->warmDemandeReports($demande);
    }
}
