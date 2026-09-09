<?php

namespace App\Console\Commands;

use App\Models\Demande;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Déplace la date de saisie (date_demande / created_at) des demandes d'une plage
 * vers une date cible, SANS modifier le statut ni les autres données.
 *
 * Les numéros acceptés sont cherchés dans DEUX colonnes :
 *   - numero_demande   (format 0216/2026)
 *   - numero_certificat (format CERT- 0216 /2026)
 *
 * Exemples :
 *   php artisan demandes:set-date 0216/26-0217/26 31/08/2026
 *   php artisan demandes:set-date 0216/26,0218/26 2026-08-31 --execute
 *   php artisan demandes:set-date 0217/26 31/08/2026 --execute
 *   php artisan demandes:set-date 1146/26-1153/26 01/09/2026 --execute
 */
class SetDateDemandesCommand extends Command
{
    protected $signature = 'demandes:set-date
                            {range : Une demande (0216/26), une liste (0216/26,0218/26) ou une plage (0216/26-0218/26)}
                            {date : Date cible (31/08/2026 ou 2026-08-31)}
                            {--execute : Appliquer les mises à jour (sans cette option : simulation uniquement)}';

    protected $description = 'Déplace la date de saisie (date_demande / created_at) d\'une plage de demandes vers une date donnée.';

    public function handle(): int
    {
        $dryRun = ! $this->option('execute');

        $numeros = $this->expandNumeros((string) $this->argument('range'));
        if ($numeros === null) {
            return self::FAILURE;
        }

        $date = $this->parseDate((string) $this->argument('date'));
        if ($date === null) {
            $this->error('Date cible invalide : utilisez jj/mm/aaaa ou aaaa-mm-jj.');

            return self::FAILURE;
        }

        if ($numeros === []) {
            $this->warn('Aucun numéro à traiter.');
        }

        $numerosDemande    = [];
        $numerosCertificat = [];
        foreach ($numeros as [$seq, $year]) {
            $numerosDemande[]    = sprintf('%04d/%d', $seq, $year);
            $numerosCertificat[] = sprintf('CERT- %04d /%d', $seq, $year);
        }

        $demandes = Demande::query()
            ->where(function ($q) use ($numerosDemande, $numerosCertificat) {
                $q->whereIn('numero_demande', $numerosDemande)
                    ->orWhereIn('numero_certificat', $numerosCertificat);
            })
            ->orderBy('numero_demande')
            ->get();

        if ($demandes->isEmpty()) {
            $this->error("Aucune demande trouvée pour : ".implode(', ', $numerosDemande).'.');

            return self::FAILURE;
        }

        // Vérifier les séquences non trouvées par aucun des deux champs.
        $foundSeqs = [];
        foreach ($demandes as $d) {
            if (preg_match('/^(\d{4})\/(\d{4})$/', (string) ($d->numero_demande ?? ''), $m)) {
                $foundSeqs[] = $m[1];
            }
            if (preg_match('/CERT-\s*(\d{4})\s*\/(\d{4})$/', (string) ($d->numero_certificat ?? ''), $m)) {
                $foundSeqs[] = $m[1];
            }
        }
        $missingPairs = array_values(array_filter($numeros, fn ($p) => ! in_array(sprintf('%04d', $p[0]), $foundSeqs, true)));

        if ($dryRun) {
            $this->warn('Mode SIMULATION — aucune écriture. Ajoutez --execute pour appliquer.');
        }

        foreach ($demandes as $d) {
            $old = $d->date_demande ?? $d->created_at;
            $time = $old ? $old->format('H:i:s') : '00:00:00';
            $nouvelleDate = $date->copy()->setTimeFromTimeString($time);

            $this->line(sprintf(
                '  %s | %s : %s → %s',
                $d->numero_demande,
                $d->numero_certificat ?? '—',
                $old?->format('d/m/Y H:i:s') ?? '—',
                $nouvelleDate->format('d/m/Y H:i:s'),
            ));
        }

        if ($missingPairs !== []) {
            $missed = array_map(fn ($p) => sprintf('%04d/%d', $p[0], $p[1]), $missingPairs);
            $this->warn('Non trouvés en base : '.implode(', ', $missed).'.');
        }

        if ($dryRun) {
            $this->info('Simulation terminée — '.$demandes->count().' demande(s) seraient modifiée(s).');

            return self::SUCCESS;
        }

        DB::transaction(function () use ($demandes, $date): void {
            foreach ($demandes as $d) {
                $time = ($d->date_demande ?? $d->created_at)?->format('H:i:s') ?? '00:00:00';
                $nouvelleDate = $date->copy()->setTimeFromTimeString($time);

                $d->date_demande = $nouvelleDate;
                $d->created_at = $nouvelleDate;
                $d->save();
            }
        });

        $this->info('Terminé — '.$demandes->count().' mise(s) à jour effectuée(s).');

        return self::SUCCESS;
    }

    /**
     * Transforme l'argument en liste de paires [seq, année].
     * Gère : 0216/26 (seul), 0216/26,0218/26 (liste), 0216/26-0218/26 (plage).
     *
     * @return list<array{int, int}>|null  null si mal formé
     */
    private function expandNumeros(string $input): ?array
    {
        $result = [];

        foreach (explode(',', $input) as $token) {
            $token = trim($token);
            if ($token === '') {
                continue;
            }

            if (str_contains($token, '-')) {
                [$start, $end] = array_map('trim', explode('-', $token, 2));
                $fStart = $this->parseSeqYear($start);
                $fEnd = $this->parseSeqYear($end);

                if ($fStart === null || $fEnd === null) {
                    $this->error("Plage invalide : $token");

                    return null;
                }

                [$seqStart, $yearStart] = $fStart;
                [$seqEnd, $yearEnd] = $fEnd;

                if ($yearStart !== $yearEnd) {
                    $this->error("Les deux bornes de la plage doivent être sur la même année : $token");

                    return null;
                }

                $lo = min($seqStart, $seqEnd);
                $hi = max($seqStart, $seqEnd);

                for ($seq = $lo; $seq <= $hi; $seq++) {
                    $result[] = [$seq, $yearStart];
                }

                continue;
            }

            $parsed = $this->parseSeqYear($token);
            if ($parsed === null) {
                $this->error("Numéro invalide : $token");

                return null;
            }

            $result[] = $parsed;
        }

        return $result;
    }

    /**
     * Lit la séquence et l'année d'un numéro (0216/26 ou 0216/2026).
     *
     * @return array{int, int}|null [seq, année]
     */
    private function parseSeqYear(string $token): ?array
    {
        if (! preg_match('#^(\d{1,4})/(\d{2}|\d{4})$#', $token, $m)) {
            return null;
        }

        $seq = (int) $m[1];
        $year = (int) $m[2];

        if ($year < 100) {
            $year += 2000;
        }

        return [$seq, $year];
    }

    private function parseDate(string $input): ?Carbon
    {
        $input = trim($input);
        foreach (['d/m/Y', 'Y-m-d'] as $format) {
            try {
                $date = Carbon::createFromFormat($format, $input);
                if ($date && $date->format($format) === $input) {
                    return $date->startOfDay();
                }
            } catch (\Throwable $e) {
                // Essai du format suivant.
            }
        }

        return null;
    }
}
