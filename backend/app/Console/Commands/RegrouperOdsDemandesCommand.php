<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class RegrouperOdsDemandesCommand extends Command
{
    protected $signature = 'demandes:regroup-ods
                            {from : Date de début incluse (01/09/2026 ou 2026-09-01)}
                            {--execute : Appliquer la renumérotation (sinon : simulation uniquement)}';

    protected $description = 'Recalcule les N° ODS affichés, par journée et immatriculation, depuis une date jusqu’à la dernière demande.';

    public function handle(): int
    {
        $from = $this->parseDate((string) $this->argument('from'));
        if ($from === null) {
            $this->error('Date invalide : utilisez jj/mm/aaaa ou aaaa-mm-jj.');

            return self::FAILURE;
        }

        $execute = (bool) $this->option('execute');

        try {
            $plan = DB::transaction(function () use ($from, $execute): array {
                // Verrouiller les compteurs avant les demandes, comme lors d'une allocation.
                $counterQuery = DB::table('demande_numero_sequences')->orderBy('annee');
                $query = DB::table('demandes')->orderBy('id');
                if ($execute) {
                    $counterQuery->lockForUpdate();
                    $query->lockForUpdate();
                }
                $counters = $counterQuery->get()->keyBy('annee');
                $all = $query->get();
                $plates = DB::table('vehicules')->pluck('immatriculation', 'id');
                $eligible = $all->filter(fn ($row) => $row->deleted_at === null
                    && $row->date_demande !== null && $row->date_demande >= $from);

                $days = [];
                $minimums = [];
                foreach ($eligible as $row) {
                    $day = substr($row->date_demande, 0, 10);
                    $year = (int) substr($day, 0, 4);
                    $number = $this->parseNumero($row->numero_demande);
                    if ($number === null || $number[1] !== $year) {
                        throw new RuntimeException("N° ODS invalide ou année différente de date_demande pour la demande #{$row->id} : {$row->numero_demande}.");
                    }
                    $minimums[$year] = min($minimums[$year] ?? $number[0], $number[0]);
                    $days[$day][] = ['row' => $row, 'sequence' => $number[0]];
                }
                ksort($days);

                $last = [];
                foreach ($minimums as $year => $minimum) {
                    $reference = null;
                    foreach ($all as $row) {
                        $number = $this->parseNumero($row->numero_demande);
                        if ($row->date_demande !== null && $row->date_demande < $from
                            && $number !== null && $number[1] === $year) {
                            $reference = max($reference ?? 0, $number[0]);
                        }
                    }
                    $last[$year] = $reference ?? $minimum - 1;
                }

                $changes = [];
                $assignments = [];
                foreach ($days as $day => $entries) {
                    $year = (int) substr($day, 0, 4);
                    // Le premier N° ODS de chaque groupe fixe sa position dans la journée.
                    usort($entries, fn ($a, $b) => [$a['sequence'], $a['row']->id] <=> [$b['sequence'], $b['row']->id]);
                    $groups = [];
                    foreach ($entries as $entry) {
                        $row = $entry['row'];
                        $plate = strtoupper(preg_replace('/\s+/u', '', (string) ($plates[$row->vehicule_id] ?? '')));
                        $key = $plate !== '' ? 'plate:'.$plate : 'request:'.$row->id;
                        $groups[$key][] = $row;
                    }
                    foreach ($groups as $group) {
                        foreach ($group as $row) {
                            $new = sprintf('%04d/%d', ++$last[$year], $year);
                            $assignments[$new] = $row->id;
                            if ($row->numero_demande !== $new) {
                                $changes[] = [
                                    'id' => $row->id,
                                    'day' => $day,
                                    'plate' => $plates[$row->vehicule_id] ?? '—',
                                    'old' => $row->numero_demande,
                                    'new' => $new,
                                ];
                            }
                        }
                    }
                }

                // Inclut les demandes supprimées et sans date : leurs numéros sont réservés.
                $ids = $eligible->keyBy('id');
                foreach ($all as $row) {
                    $number = $this->parseNumero($row->numero_demande);
                    if (! $ids->has($row->id) && $number !== null) {
                        $normalized = sprintf('%04d/%d', $number[0], $number[1]);
                        if (isset($assignments[$normalized])) {
                            throw new RuntimeException("Collision : le N° ODS {$normalized} appartient à la demande hors périmètre #{$row->id}. Aucune modification.");
                        }
                    }
                }

                if ($execute && $eligible->isNotEmpty()) {
                    // Libérer tous les numéros concernés avant l'attribution définitive.
                    foreach ($changes as $change) {
                        do {
                            $temporary = 'TMP-ODS-'.Str::uuid();
                        } while (DB::table('demandes')->where('numero_demande', $temporary)->exists());
                        DB::table('demandes')->where('id', $change['id'])->update(['numero_demande' => $temporary]);
                    }
                    foreach ($changes as $change) {
                        // Query Builder ne modifie ni updated_at ni les données métier.
                        DB::table('demandes')->where('id', $change['id'])->update(['numero_demande' => $change['new']]);
                    }
                    foreach ($last as $year => $value) {
                        // Le prochain numéro suit le maximum final, y compris les
                        // numéros réservés par les demandes hors périmètre.
                        foreach ($all as $row) {
                            $number = $this->parseNumero($row->numero_demande);
                            if (! $ids->has($row->id) && $number !== null && $number[1] === $year) {
                                $value = max($value, $number[0]);
                            }
                        }
                        if (! $counters->has($year)) {
                            DB::table('demande_numero_sequences')->insert([
                                'annee' => $year,
                                'last_num' => max($value, (int) config("document_sequences.initial_last_num.{$year}.demande", 0)),
                                'created_at' => now(),
                                'updated_at' => now(),
                            ]);
                        } elseif ($value !== (int) $counters[$year]->last_num) {
                            DB::table('demande_numero_sequences')->where('annee', $year)
                                ->update(['last_num' => $value, 'updated_at' => now()]);
                        }
                    }
                }

                return ['changes' => $changes, 'count' => $eligible->count(), 'days' => count($days)];
            });
        } catch (\Throwable $e) {
            $this->error('Renumérotation annulée : '.$e->getMessage());

            return self::FAILURE;
        }

        $this->table(['ID', 'Date', 'Immatriculation', 'Ancien N° ODS', 'Nouveau N° ODS'],
            array_map(fn ($change) => array_values($change), $plan['changes']));
        $this->info(sprintf('%d demande(s), %d journée(s), %d changement(s) depuis le %s.',
            $plan['count'], $plan['days'], count($plan['changes']), $from));
        $this->info($execute
            ? 'Terminé — seuls les N° ODS affichés (numero_demande) ont été recalculés ; compteur de création synchronisé.'
            : 'Simulation terminée — aucune écriture. Ajoutez --execute pour appliquer.');

        return self::SUCCESS;
    }

    private function parseNumero(string $value): ?array
    {
        if (! preg_match('#^\s*(\d+)\s*/\s*(\d{2}|\d{4})\s*$#', $value, $matches)) {
            return null;
        }

        return [(int) $matches[1], strlen($matches[2]) === 2 ? 2000 + (int) $matches[2] : (int) $matches[2]];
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
