<?php

namespace App\Jobs;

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

        $reportCacheService->warmDemandeReports($demande);
    }
}
