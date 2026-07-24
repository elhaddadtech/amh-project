<?php

namespace Database\Seeders;

use App\Models\MaterielControle;
use Illuminate\Database\Seeder;

class MaterielControleSeeder extends Seeder
{
    protected array $materiels = [
        [
            'code_amh' => 'AMH:001',
            'nom' => 'Tachygraphe',
            'description' => 'Équipement de contrôle du véhicule - Installateur',
            'categorie' => 'electronique',
            'est_obligatoire' => true,
        ],
        [
            'code_amh' => 'AMH:002',
            'nom' => 'Générateur Capteur',
            'description' => 'Capteur du tachygraphe - Installateur',
            'categorie' => 'electronique',
            'est_obligatoire' => true,
        ],
        [
            'code_amh' => 'AMH:003',
            'nom' => 'Faisceau alimentation / ADR',
            'description' => 'Circuit d\'alimentation - Installateur',
            'categorie' => 'electrique',
            'est_obligatoire' => true,
        ],
        [
            'code_amh' => 'AMH:004',
            'nom' => 'Faisceau vitesse',
            'description' => 'Faisceau du capteur de vitesse - Installateur',
            'categorie' => 'electrique',
            'est_obligatoire' => true,
        ],
        [
            'code_amh' => 'AMH:005',
            'nom' => 'État tableau de bord',
            'description' => 'Contrôle du tableau de bord - Installateur',
            'categorie' => 'mecanique',
            'est_obligatoire' => true,
        ],
        [
            'code_amh' => 'AMH:006',
            'nom' => 'État boîte de vitesse',
            'description' => 'Vérification de la boîte de vitesse - Installateur',
            'categorie' => 'mecanique',
            'est_obligatoire' => true,
        ],
        [
            'code_amh' => 'AMH:007',
            'nom' => 'Autres éléments',
            'description' => 'Autres vérifications - Installateur',
            'categorie' => 'mecanique',
            'est_obligatoire' => false,
        ],
        [
            'code_amh' => 'AMH:008',
            'nom' => 'Plaquette installation',
            'description' => 'Présence et plombage de la plaquette d\'installation - Vérificateur',
            'categorie' => 'mecanique',
            'est_obligatoire' => true,
        ],
        [
            'code_amh' => 'AMH:009',
            'nom' => 'Tests et vérifications',
            'description' => 'Vérification des coefficients et tests chronotachygraphe - Vérificateur',
            'categorie' => 'electronique',
            'est_obligatoire' => true,
        ],
        [
            'code_amh' => 'AMH:010',
            'nom' => 'Plombage tachygraphe',
            'description' => 'Vérification des plombages du tachygraphe',
            'categorie' => 'mecanique',
            'est_obligatoire' => true,
        ],
        [
            'code_amh' => 'AMH:011',
            'nom' => 'Plombage capteur',
            'description' => 'Vérification du plombage du capteur de vitesse',
            'categorie' => 'mecanique',
            'est_obligatoire' => true,
        ],
        [
            'code_amh' => 'AMH:012',
            'nom' => 'Banc à rouleaux',
            'description' => 'Équipement de test pour mesures dynamiques (test 1000m)',
            'categorie' => 'electronique',
            'est_obligatoire' => true,
        ],
        [
            'code_amh' => 'AMH:013',
            'nom' => 'Testeur de vitesse',
            'description' => 'Appareil de mesure de vitesse chrono',
            'categorie' => 'electronique',
            'est_obligatoire' => true,
        ],
        [
            'code_amh' => 'AMH:014',
            'nom' => 'Manomètre',
            'description' => 'Mesure de pression des pneus',
            'categorie' => 'mecanique',
            'est_obligatoire' => true,
        ],
        [
            'code_amh' => 'AMH:015',
            'nom' => 'Pied à coulisse',
            'description' => 'Mesure d\'usure des pneus',
            'categorie' => 'mecanique',
            'est_obligatoire' => true,
        ],
        [
            'code_amh' => 'AMH:016',
            'nom' => 'Thermomètre',
            'description' => 'Mesure de température ambiante pour les essais',
            'categorie' => 'electronique',
            'est_obligatoire' => false,
        ],
    ];

    public function run(): void
    {
        foreach ($this->materiels as $materiel) {
            MaterielControle::query()->updateOrCreate(
                ['code_amh' => $materiel['code_amh']],
                [
                    'designation' => $materiel['nom'],
                    'categorie' => $materiel['categorie'],
                    'actif' => true,
                ],
            );
        }
    }
}
