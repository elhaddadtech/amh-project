<?php

namespace Database\Seeders;

use App\Models\QuestionControle;
use Illuminate\Database\Seeder;

class QuestionsControleSeeder extends Seeder
{
    /**
     * Liste des questions pour la fiche d'intervention VAI
     */
    protected array $questions = [
        // ==================== CONDITIONS D'ESSAI ====================
        [
            'categorie' => 'VAI',
            'question_text' => 'VEHICULE A VIDE',
            'type_reponse' => 'ok_nok',
            'seuil_vai' => null,
            'seuil_vp' => null,
            'ordre' => 1,
            'obligatoire' => true,
        ],
        [
            'categorie' => 'VAI',
            'question_text' => 'VEHICULE EN BON ETAT DE MARCHE',
            'type_reponse' => 'ok_nok',
            'seuil_vai' => null,
            'seuil_vp' => null,
            'ordre' => 2,
            'obligatoire' => true,
        ],
        [
            'categorie' => 'VAI',
            'question_text' => 'PRESSION DES PNEUS',
            'type_reponse' => 'ok_nok',
            'seuil_vai' => null,
            'seuil_vp' => null,
            'ordre' => 3,
            'obligatoire' => true,
        ],
        [
            'categorie' => 'VAI',
            'question_text' => 'USURE DES PNEUS',
            'type_reponse' => 'ok_nok',
            'seuil_vai' => null,
            'seuil_vp' => null,
            'ordre' => 4,
            'obligatoire' => true,
        ],

        // ==================== CONTROLE DU CHRONOTACHYGRAPHE ====================
        [
            'categorie' => 'VAI',
            'question_text' => 'ETAT GENERAL DU CHRONOTACHYGRAPHE',
            'type_reponse' => 'ok_nok',
            'seuil_vai' => null,
            'seuil_vp' => null,
            'ordre' => 5,
            'obligatoire' => true,
        ],
        [
            'categorie' => 'VAI',
            'question_text' => 'CONCORDANCE DES INFORMATIONS DU CARNET AVEC LA PLAQUE SIGNALETIQUE',
            'type_reponse' => 'ok_nok',
            'seuil_vai' => null,
            'seuil_vp' => null,
            'ordre' => 6,
            'obligatoire' => true,
        ],
        [
            'categorie' => 'VAI',
            'question_text' => 'FONCTIONNEMENT DES TOUCHES',
            'type_reponse' => 'ok_nok',
            'seuil_vai' => null,
            'seuil_vp' => null,
            'ordre' => 7,
            'obligatoire' => true,
        ],
        [
            'categorie' => 'VAI',
            'question_text' => 'AUTHENTICITE DU N° DE SERIE',
            'type_reponse' => 'ok_nok',
            'seuil_vai' => null,
            'seuil_vp' => null,
            'ordre' => 8,
            'obligatoire' => true,
        ],
        [
            'categorie' => 'VAI',
            'question_text' => 'FAISCEAU ALIMENTATION ET FAISCEAU DE VITESSE',
            'type_reponse' => 'ok_nok',
            'seuil_vai' => null,
            'seuil_vp' => null,
            'ordre' => 9,
            'obligatoire' => true,
        ],
        [
            'categorie' => 'VAI',
            'question_text' => 'PRESENCE DE MARQUE VP1',
            'type_reponse' => 'ok_nok',
            'seuil_vai' => null,
            'seuil_vp' => null,
            'ordre' => 10,
            'obligatoire' => true,
        ],
        [
            'categorie' => 'VAI',
            'question_text' => 'CONTROLE DES SCELLEMENTS',
            'type_reponse' => 'ok_nok',
            'seuil_vai' => null,
            'seuil_vp' => null,
            'ordre' => 11,
            'obligatoire' => true,
        ],
        [
            'categorie' => 'VAI',
            'question_text' => 'ECRAN D\'AFFICHAGE DU CHRONOTACHYGRAPHE',
            'type_reponse' => 'ok_nok',
            'seuil_vai' => null,
            'seuil_vp' => null,
            'ordre' => 12,
            'obligatoire' => true,
        ],
    ];

    public function run(): void
    {
        foreach ($this->questions as $question) {
            QuestionControle::query()->updateOrCreate(
                [
                    'categorie' => $question['categorie'],
                    'question_text' => $question['question_text'],
                ],
                [
                    'type_reponse' => $question['type_reponse'],
                    'options_select' => null,
                    'seuil_vai' => $question['seuil_vai'],
                    'seuil_vp' => $question['seuil_vp'],
                    'ordre' => $question['ordre'],
                    'obligatoire' => $question['obligatoire'],
                    'actif' => true,
                ],
            );
        }
    }
}
