<?php

namespace Database\Seeders;

use App\Models\MarquePneu;
use Illuminate\Database\Seeder;

class MarquePneuSeeder extends Seeder
{
    /** @var list<string> */
    protected array $marques = [
        'Sava',
        'Lassa',
        'Continental',
        'Goodyear',
        'Bridgestone',
        'Michelin',
    ];

    public function run(): void
    {
        foreach ($this->marques as $i => $libelle) {
            MarquePneu::query()->updateOrCreate(
                ['libelle' => $libelle],
                [
                    'ordre' => $i + 1,
                    'actif' => true,
                ],
            );
        }
    }
}
