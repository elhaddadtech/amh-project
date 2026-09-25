<?php

namespace App\Console\Commands;

use App\Models\Demande;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Aligne rejets_demande.date_rejet sur demandes.date_demande pour les
 * demandes rejetées (statut = rejetee) dont la date du rapport
 * (demandes.date_demande) tombe dans une plage donnée.
 *
 * Le rapport « Rapport de demande rejetée » (EN-VER-REJ) affiche en tête
 * « Date » = demandes.date_demande et l'élément « Date de rejet » lit
 * rejets_demande.date_rejet. Ces deux dates doivent être identiques.
 *
 * Seul rejets_demande.date_rejet (du rejet le plus récent) est modifié.
 * Aucun autre champ n'est touché : statut, numéros, date_demande,
 * métadonnées, documents, validations, signatures…
 *
 * Exemples :
 *   php artisan demandes:corriger-date-rejet                    (simulation)
 *   php artisan demandes:corriger-date-rejet --execute          (applique)
 *   php artisan demandes:corriger-date-rejet --debut=01/09/2026 --fin=05/09/2026
 *   php artisan demandes:corriger-date-rejet --debut=01/09/2026 --fin=05/09/2026 --execute
 */
class CorrigerDateRejetCommand extends Command
{
    protected $signature = 'demandes:corriger-date-rejet
                            {--execute : Appliquer les corrections (sans cette option : simulation)}
                            {--debut= : Borne début (jj/mm/aaaa), défaut 01/09/2026}
                            {--fin= : Borne fin (jj/mm/aaaa), défaut 05/09/2026}';

    protected $description = "Aligne la date de rejet (EN-VER-REJ) sur la date du rapport pour les demandes rejetées d'une plage.";

    public function handle(): int
    {
        $execute  = (bool) $this->option('execute');
        $debut    = $this->parseDate((string) $this->option('debut'), '01/09/2026');
        $fin      = $this->parseDate((string) $this->option('fin'), '05/09/2026');

        if ($debut === null || $fin === null) {
            $this->error('Date invalide — utilisez le format jj/mm/aaaa.');

            return self::FAILURE;
        }
        if ($fin->lt($debut)) {
            $this->error('La borne de fin précède la borne de début.');

            return self::FAILURE;
        }

        $this->info(sprintf(
            'Plage analysée : %s → %s (basée sur la date du rapport : demandes.date_demande).',
            $debut->format('d/m/Y'),
            $fin->format('d/m/Y'),
        ));

        $demandes = Demande::query()
            ->where('statut', 'rejetee')
            ->whereNotNull('date_demande')
            ->whereBetween('date_demande', [
                $debut->startOfDay(),
                $fin->endOfDay(),
            ])
            ->with('latestRejet')
            ->orderBy('date_demande')
            ->get();

        if ($demandes->isEmpty()) {
            $this->warn('Aucune demande rejetée trouvée sur cette plage.');

            return self::SUCCESS;
        }

        if (! $execute) {
            $this->warn('Mode SIMULATION — aucune écriture. Ajoutez --execute pour appliquer.');
        }

        $compteur = 0;
        foreach ($demandes as $demande) {
            $rejet = $demande->latestRejet;
            if ($rejet === null) {
                continue;
            }

            $dateDemande = $demande->date_demande;
            $dateRejet   = $rejet->date_rejet;

            $this->line(sprintf(
                '  %s | certificat %s | date_rejet : %s → %s',
                $demande->numero_demande,
                $demande->numero_certificat ?? '?',
                $dateRejet?->format('d/m/Y H:i') ?? '—',
                $dateDemande->format('d/m/Y H:i'),
            ));

            if (! $execute) {
                continue;
            }

            DB::transaction(function () use ($rejet, $dateDemande): void {
                $rejet->date_rejet = $dateDemande;
                $rejet->save();
            });
            $compteur++;
        }

        $this->line('');
        $this->info(sprintf(
            'Terminé — %d rejet(s) %s.',
            $compteur,
            $execute ? 'corrigé(s)' : 'à corriger (simulation)',
        ));

        return self::SUCCESS;
    }

    private function parseDate(string $input, string $default): ?Carbon
    {
        $input = trim($input);
        if ($input === '') {
            $input = $default;
        }

        foreach (['d/m/Y', 'd/m/y'] as $format) {
            try {
                $date = Carbon::createFromFormat('!' . $format, $input);
                if ($date !== false && $date->format($format) === $input) {
                    return $date->startOfDay();
                }
            } catch (\Throwable $e) {
                // Essaie le format suivant.
            }
        }

        return null;
    }
}
