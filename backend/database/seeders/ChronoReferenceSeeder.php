<?php

namespace Database\Seeders;

use App\Models\ChronoMarque;
use App\Models\ChronoMarqueOption;
use App\Models\ChronoVMaxOption;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Données de référence wizard « Information chronotachygraphe »
 *
 * Ne touche qu’aux tables chrono_marque_options, chrono_marques, chrono_v_max_options
 * (pas aux utilisateurs, clients, chronotachygraphes métier, etc.).
 */
class ChronoReferenceSeeder extends Seeder
{
    public function run(): void
    {
        $this->clearChronoReferenceTablesOnly();

        DB::transaction(function () {

            foreach ([125, 140, 180] as $i => $v) {
                ChronoVMaxOption::query()->create([
                    'valeur' => $v,
                    'ordre' => $i,
                ]);
            }

            $data = [

                [
                    'libelle' => 'KIENZLE',
                    'ordre' => 0,

                    'types' => $this->dedupeStrings([
                        '1318-02',
                        '1318-06',
                        '1318-06.15',
                        '131824',
                        '131825',
                        '1318-26.70 42',
                        '131827',
                        '1318-xxx',
                        '1324-1323',
                        '1324',
                        'MTCO 1324',
                        '1324-xxx',
                        'MTCO 1390',
                    ]),

                    'homologations' => $this->dedupeStrings([
                        'MA 1001 / 2.03.96',
                        'MA 1008 / 2.10.97',
                        'MA 1013 / 2.22.99',
                        'MA 1005 / 2.05.97',
                        'MA 1005 / 2.09.97',
                        'MA 1005 / 2.24.00',
                        'MA 1009 / 2.12.98',
                        'MA 1009 / 2.52.04',
                        'MA 1018 / 2.33.02',
                        'MA 1004 / 2.04.97',
                        'MA 0004/C/07 / 2.60.07',
                        'MA 0001/C/07 / 2.63.07',
                        'MA 2.77.13 / 2.77.13',
                        'MA 2.78.13 / 2.78.13',
                        'MA 2.69.10 / 2.69.10',
                        'MA 1014 / 2.86.20',
                        'MA 1015 / 2.38.02',
                        'MA 1022 / 2.86.20',
                        'MA 2.59.07 / 2.59.07',
                        'MA 2.65.08 / 2.65.08',
                        'MA 0003/C/07 / 2.86.20',
                        'MA 2.79.13 / 2.79.13',
                        'MA 2.80.13 / 2.80.13',
                        'MA 1036 / 2.85.20',
                        'MA 1038 / 2.54.04',
                    ]),
                ],

                [
                    'libelle' => 'VEEDER-ROOT',
                    'ordre' => 1,

                    'types' => $this->dedupeStrings([
                        'KH 8404',
                        'KH 8406',
                        'KG 8404',
                        'KG 8406',
                        'KG 8456',
                        'SG 8406',
                        'HA 8406',
                        '8400 xx',
                        '8400-xxx',
                        '2404',
                        '2406',
                        '2404 KGA',
                        '2406 KGA',
                        '2406 KHA',
                        '2406 KAA',
                        '2416 KAA',
                        '2416 VAA',
                        '2400xx',
                        'Séries 2400',
                        '24xx xxx',
                        '240xx xxx',
                    ]),

                    'homologations' => $this->dedupeStrings([
                        'MA1007 / 2.08.97',
                        'MA1007 / 2.18.98',
                        'MA 1024 / 2.01.96',
                        'MA 1024 / 2.15.98',
                        'MA 1002 / 2.40.02',
                        'MA 1006 / 2.25.00',
                        'MA 1003 / 2.32.02',
                        'MA 1011 / 2.13.98',
                        'MA 1011 / 2.26.01',
                        'MA 1012 / 2.19.98',
                        'MA 1017 / 2.31.02',
                        'MA 2.61.07 / 2.61.07',
                        'MA 2.81.13 / 2.81.13',
                        'MA 2.82.13 / 2.82.13',
                        'MA1021 / 2.36.02',
                        'MA1020 / 2.35.02',
                        'MA 1028 / 2.44.03',
                        'MA 1029 / 2.45.03',
                        'MA 1025 / 2.41.03',
                        'MA 1027 / 2.43.03',
                        'MA2.71.11 / 2.75.13',
                        'MA 1030 / 2.46.03',
                        'MA 2.67.09 / 2.67.09',
                    ]),
                ],

                [
                    'libelle' => 'SARA ELECTRONIQUE',
                    'ordre' => 2,

                    'types' => $this->dedupeStrings([
                        'SE 2306 xxx',
                    ]),

                    'homologations' => $this->dedupeStrings([
                        'MA 2.83.15 / 2.83.15',
                    ]),
                ],

                [
                    'libelle' => 'YAZAKI',
                    'ordre' => 3,

                    'types' => $this->dedupeStrings([
                        'MTC018',
                        'MTC 20',
                    ]),

                    'homologations' => $this->dedupeStrings([
                        'MA 1010 / 2.11.97',
                        'MA 1032 / 2.48.04',
                    ]),
                ],

                [
                    'libelle' => 'ACTIA',
                    'ordre' => 4,

                    'types' => $this->dedupeStrings([
                        '028/2.24.2.0',
                        'SMARTACH STDII',
                    ]),

                    'homologations' => $this->dedupeStrings([
                        'MA 1026 / 2.42.03',
                        'MA 2.74.13 / 2.74.13',
                        'MA 2.70.10 / 2.70.10',
                    ]),
                ],

                [
                    'libelle' => 'MOTOR METER',
                    'ordre' => 5,

                    'types' => $this->dedupeStrings([
                        'EGK 100',
                        'FS 100',
                    ]),

                    'homologations' => $this->dedupeStrings([
                        'MA 1019 / 2.34.02',
                        'MA 1023 / 2.39.02',
                    ]),
                ],

                [
                    'libelle' => 'MECANICA FINA',
                    'ordre' => 6,

                    'types' => $this->dedupeStrings([
                        'CE 102-1',
                    ]),

                    'homologations' => $this->dedupeStrings([
                        'MA 1039 / 2.56.05',
                    ]),
                ],

                [
                    'libelle' => 'POLTIK',
                    'ordre' => 7,

                    'types' => $this->dedupeStrings([
                        '026/10',
                    ]),

                    'homologations' => $this->dedupeStrings([
                        'MA 1016 / 2.30.02',
                    ]),
                ],

            ];

            foreach ($data as $block) {

                $marque = ChronoMarque::query()->create([
                    'libelle' => $block['libelle'],
                    'ordre' => $block['ordre'],
                ]);

                foreach ($block['types'] as $ord => $lib) {
                    ChronoMarqueOption::query()->create([
                        'chrono_marque_id' => $marque->id,
                        'option_type' => 'type_modele',
                        'libelle' => $lib,
                        'ordre' => $ord,
                    ]);
                }

                foreach ($block['homologations'] as $ord => $lib) {
                    ChronoMarqueOption::query()->create([
                        'chrono_marque_id' => $marque->id,
                        'option_type' => 'numero_homologation',
                        'libelle' => $lib,
                        'ordre' => $ord,
                    ]);
                }
            }
        });
    }

    /**
     * Vide uniquement les tables de référence chronotachygraphe (wizard).
     */
    private function clearChronoReferenceTablesOnly(): void
    {
        Schema::withoutForeignKeyConstraints(function (): void {
            DB::table('chrono_marque_options')->truncate();
            DB::table('chrono_marques')->truncate();
            DB::table('chrono_v_max_options')->truncate();
        });
    }

    /**
     * @param array<int, string> $arr
     * @return array<int, string>
     */
    private function dedupeStrings(array $arr): array
    {
        $out = [];
        $seen = [];

        foreach ($arr as $s) {

            $t = trim((string) $s);

            if ($t === '' || isset($seen[$t])) {
                continue;
            }

            $seen[$t] = true;
            $out[] = $t;
        }

        return $out;
    }
}