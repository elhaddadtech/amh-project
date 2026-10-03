<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class PermuterOdsDemandesCommand extends Command
{
    protected $signature = 'demandes:swap-ods
                            {ods1 : Premier N° ODS (0456/26 ou 0456/2026)}
                            {ods2 : Deuxième N° ODS (0455/26 ou 0455/2026)}
                            {--execute : Appliquer la permutation (sinon : simulation uniquement)}';

    protected $description = 'Permute uniquement les N° ODS de deux demandes, sans modifier leurs autres informations.';

    public function handle(): int
    {
        $ods1 = $this->normalizeNumero((string) $this->argument('ods1'));
        $ods2 = $this->normalizeNumero((string) $this->argument('ods2'));

        if ($ods1 === null || $ods2 === null) {
            $this->error('N° ODS invalide : utilisez 0456/26 ou 0456/2026.');

            return self::FAILURE;
        }

        if ($ods1 === $ods2) {
            $this->error('Les deux N° ODS doivent être différents.');

            return self::FAILURE;
        }

        try {
            $rows = DB::transaction(function () use ($ods1, $ods2): array {
                $variants = [];
                foreach ([$ods1, $ods2] as $numero) {
                    $variants[] = $numero;
                    $variants[] = substr($numero, 0, -4).substr($numero, -2);
                }

                $demandes = DB::table('demandes')
                    // Le tableau Demandes affiche numero_demande sous le libellé « N° ODS ».
                    ->whereIn(DB::raw("REPLACE(numero_demande, ' ', '')"), $variants)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();

                $pair = [];
                foreach ([$ods1, $ods2] as $numero) {
                    $matches = $demandes->filter(fn ($demande) => $this->normalizeNumero($demande->numero_demande) === $numero);

                    if ($matches->count() !== 1) {
                        throw new RuntimeException(sprintf(
                            'N° ODS %s : %d demande(s) trouvée(s), exactement une est nécessaire. Aucune modification.',
                            $numero,
                            $matches->count(),
                        ));
                    }

                    $demande = $matches->first();
                    if ($demande->deleted_at !== null) {
                        throw new RuntimeException('La demande portant le N° ODS '.$numero.' est supprimée. Aucune modification.');
                    }
                    $pair[] = $demande;
                }

                [$first, $second] = $pair;
                $rows = [
                    [$first->id, $first->numero_demande, $second->numero_demande],
                    [$second->id, $second->numero_demande, $first->numero_demande],
                ];

                if ($this->option('execute')) {
                    // numero_demande est non nullable et unique : une valeur temporaire
                    // libère le premier numéro pendant la transaction.
                    // Query Builder préserve updated_at et ne déclenche aucun événement métier.
                    do {
                        $temporary = 'TMP-ODS-'.Str::uuid();
                    } while (DB::table('demandes')->where('numero_demande', $temporary)->exists());

                    DB::table('demandes')->where('id', $first->id)->update(['numero_demande' => $temporary]);
                    DB::table('demandes')->where('id', $second->id)->update(['numero_demande' => $first->numero_demande]);
                    DB::table('demandes')->where('id', $first->id)->update(['numero_demande' => $second->numero_demande]);
                }

                return $rows;
            });
        } catch (\Throwable $e) {
            $this->error('Permutation annulée : '.$e->getMessage());

            return self::FAILURE;
        }

        $this->table(['ID', 'Ancien N° ODS', 'Nouveau N° ODS'], $rows);

        if (! $this->option('execute')) {
            $this->info('Simulation terminée — aucune modification. Ajoutez --execute pour appliquer.');
        } else {
            $this->info('Permutation terminée — seuls les deux N° ODS ont été modifiés.');
        }

        return self::SUCCESS;
    }

    private function normalizeNumero(string $input): ?string
    {
        if (! preg_match('#^\s*(\d{1,4})\s*/\s*(\d{2}|\d{4})\s*$#', $input, $matches)) {
            return null;
        }

        $year = strlen($matches[2]) === 2 ? 2000 + (int) $matches[2] : (int) $matches[2];

        return sprintf('%04d/%04d', (int) $matches[1], $year);
    }
}
