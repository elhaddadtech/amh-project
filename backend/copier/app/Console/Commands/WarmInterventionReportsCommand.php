<?php

namespace App\Console\Commands;

use App\Models\Demande;
use App\Services\InterventionReportCacheService;
use Illuminate\Console\Command;

class WarmInterventionReportsCommand extends Command
{
    protected $signature = 'interventions:warm-reports {--days=30 : Ne traiter que les demandes validées mises à jour depuis N jours}';

    protected $description = 'Pré-génère le cache JSON/PDF des rapports fiche installation et rapport de vérification pour les demandes validées récentes';

    public function handle(InterventionReportCacheService $service): int
    {
        $days = max(1, (int) $this->option('days'));

        $ids = Demande::query()
            ->where('statut', 'validee')
            ->where('updated_at', '>=', now()->subDays($days))
            ->orderBy('id')
            ->pluck('id');

        $this->info('Demandes à traiter : '.$ids->count());

        foreach ($ids as $id) {
            $demande = Demande::query()->find($id);
            if ($demande === null) {
                continue;
            }
            $service->warmDemandeReports($demande);
            $this->line('OK demande #'.$id);
        }

        $this->info('Terminé.');

        return self::SUCCESS;
    }
}
