<?php

namespace Database\Seeders;

use App\Models\DemandeType;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(MaterielControleSeeder::class);
        $this->call(MarquePneuSeeder::class);
        $this->call(QuestionsControleSeeder::class);
        $this->call(ChronoReferenceSeeder::class);

        foreach (
            [
                ['code' => 'installation', 'libelle' => 'Installation + VAI', 'actif' => true],
                ['code' => 'vai', 'libelle' => 'Vérification après installation', 'actif' => false],
                ['code' => 'vp', 'libelle' => 'Vérification périodique', 'actif' => true],
            ] as $row
        ) {
            DemandeType::query()->updateOrCreate(
                ['code' => $row['code']],
                [
                    'libelle' => $row['libelle'],
                    'description' => null,
                    'workflow_definition' => null,
                    'actif' => $row['actif'],
                ],
            );
        }

        $password = Hash::make('password');

        User::query()->updateOrCreate(
            ['email' => 'admin@amh.ma'],
            [
                'nom' => 'Admin',
                'password' => $password,
                'role' => 'admin',
                'active' => true,
                'signature_active' => true,
            ],
        );

        User::query()->updateOrCreate(
            ['email' => 'dv@amh.ma'],
            [
                'nom' => 'ADV Principal',
                'password' => $password,
                'role' => 'dv',
                'active' => true,
            ],
        );

        User::query()->updateOrCreate(
            ['email' => 'installateur1@amh.ma'],
            [
                'nom' => 'Installateur 1',
                'password' => $password,
                'role' => 'installateur',
                'active' => true,
            ],
        );

        User::query()->updateOrCreate(
            ['email' => 'verificateur1@amh.ma'],
            [
                'nom' => 'Vérificateur 1',
                'password' => $password,
                'role' => 'verificateur',
                'active' => true,
            ],
        );

        User::query()->updateOrCreate(
            ['email' => 'rtc1@amh.ma'],
            [
                'nom' => 'RTC 1',
                'password' => $password,
                'role' => 'rts',
                'active' => true,
                'signature_active' => true,
            ],
        );

        User::query()->updateOrCreate(
            ['email' => 'signature@amh.ma'],
            [
                'nom' => 'Compte Signature Client',
                'password' => $password,
                'role' => 'signature_client',
                'active' => true,
                'signature_active' => false,
            ],
        );
    }
}
