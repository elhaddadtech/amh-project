<?php

namespace App\Console\Commands;

use App\Models\Demande;
use App\Services\DemandeListExportService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;

class ExporterDemandesCommand extends Command
{
    protected $signature = 'demandes:export
                            {--from= : Première date incluse (01/09/2026 ou 2026-09-01)}
                            {--to= : Dernière date incluse (30/09/2026 ou 2026-09-30)}
                            {--output= : Chemin du fichier .csv ou .xlsx (par défaut : storage/app/demandes-export-DATE.csv)}';

    protected $description = 'Exporte les demandes d’une période en CSV ou XLSX, avec le même ordre, dates et certificats que le tableau de l’application.';

    public function handle(DemandeListExportService $service): int
    {
        $from = $this->parseDate((string) $this->option('from'));
        $to = $this->parseDate((string) $this->option('to'));
        if ($from === null || $to === null) {
            $this->error('Options --from et --to obligatoires : jj/mm/aaaa ou aaaa-mm-jj.');

            return self::FAILURE;
        }
        if ($to < $from) {
            $this->error('La date --to précède la date --from.');

            return self::FAILURE;
        }

        $path = trim((string) $this->option('output'));
        if ($path === '') {
            $path = storage_path('app/demandes-export-'.now()->format('Y-m-d_His').'.csv');
        }
        $format = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        if (! in_array($format, ['csv', 'xlsx'], true)) {
            $this->error('Le fichier --output doit avoir une extension .csv ou .xlsx.');

            return self::FAILURE;
        }

        try {
            File::ensureDirectoryExists(dirname($path));
            $query = Demande::query()
                ->whereDate('date_demande', '>=', $from)
                ->whereDate('date_demande', '<=', $to);
            $count = $service->writeFile($query, $path, $format);
        } catch (\Throwable $e) {
            $this->error('Export impossible : '.$e->getMessage());

            return self::FAILURE;
        }

        $this->info(sprintf('Export terminé : %d demande(s), du %s au %s.', $count, $from, $to));
        $this->line('Fichier : '.(realpath($path) ?: $path));

        return self::SUCCESS;
    }

    private function parseDate(string $value): ?string
    {
        foreach (['d/m/Y', 'Y-m-d'] as $format) {
            try {
                $date = Carbon::createFromFormat('!'.$format, trim($value));
                if ($date !== false && $date->format($format) === trim($value)) {
                    return $date->format('Y-m-d');
                }
            } catch (\Throwable $e) {
                // Essayer le format suivant.
            }
        }

        return null;
    }
}
