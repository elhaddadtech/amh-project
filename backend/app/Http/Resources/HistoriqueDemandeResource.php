<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class HistoriqueDemandeResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'ancien_statut' => $this->ancien_statut,
            'nouveau_statut' => $this->nouveau_statut,
            'commentaire' => $this->commentaire,
            'changements' => $this->extractChangements(),
            'context_label' => $this->extractContextLabel(),
            'date_changement' => $this->date_changement,
            'utilisateur' => new UserResource($this->whenLoaded('utilisateur')),
        ];
    }

    /**
     * @return array<int, array<string, string>>
     */
    private function extractChangements(): array
    {
        $changes = [];

        if ($this->ancien_statut !== null || $this->nouveau_statut !== null) {
            $changes[] = [
                'type' => 'statut',
                'champ' => 'statut',
                'champ_libelle' => 'Statut',
                'ancienne_valeur' => $this->displayHistoryValue($this->ancien_statut),
                'nouvelle_valeur' => $this->displayHistoryValue($this->nouveau_statut),
            ];
        }

        $commentaire = trim((string) ($this->commentaire ?? ''));
        if ($commentaire === '') {
            return $changes;
        }

        $details = $commentaire;
        if (preg_match('/^Correction admin (?:intervention|demande) #[0-9]+(?:\s*\([^)]+\))?:\s*(.+)$/u', $commentaire, $matches) === 1) {
            $details = $matches[1];
        }

        foreach (preg_split('/;\s*/u', $details) ?: [] as $part) {
            $part = trim($part);
            if ($part === '') {
                continue;
            }

            if (preg_match('/^(.+?):\s*(.*?)\s*->\s*(.*)$/u', $part, $matches) !== 1) {
                continue;
            }

            $field = trim($matches[1]);
            $old = trim($matches[2]);
            $new = trim($matches[3]);

            $changes[] = [
                'type' => 'champ',
                'champ' => $field,
                'champ_libelle' => $this->formatFieldLabel($field),
                'ancienne_valeur' => $this->displayHistoryValue($old),
                'nouvelle_valeur' => $this->displayHistoryValue($new),
            ];
        }

        return $changes;
    }

    private function extractContextLabel(): ?string
    {
        $commentaire = trim((string) ($this->commentaire ?? ''));
        if (preg_match('/^Correction admin intervention #([0-9]+)\s*\(([^)]+)\):/u', $commentaire, $matches) === 1) {
            return 'Intervention #'.$matches[1].' - '.$matches[2];
        }

        if (preg_match('/^Correction admin demande #([0-9]+):/u', $commentaire, $matches) === 1) {
            return 'Demande #'.$matches[1];
        }

        return null;
    }

    private function formatFieldLabel(string $field): string
    {
        $parts = explode('.', $field);
        $labels = [
            'conditions_prealable' => 'Conditions prealables',
            'plombages_controle' => 'Plombages',
            'controle_disque' => 'Controle disque',
            'essais_metrologique' => 'Essais metrologiques',
            'test_1000m' => 'Test 1000m',
            'reponses_questions' => 'Questions',
            'metadata_vai' => 'Donnees VAI',
            'k_cor' => 'K corrige',
            'k_ins' => 'K installe',
            'w_cor' => 'W corrige',
            'w_ins' => 'W installe',
            'w_moyen' => 'W moyen',
            'l_cor_mm' => 'L corrige',
            'l_ins_mm' => 'L installe',
            'l_moyen_mm' => 'L moyen',
            'reponse_ok_nok' => 'Reponse OK/NOK',
            'reponse_valeur' => 'Valeur',
            'reponse_texte' => 'Texte',
        ];

        $readable = array_map(function (string $part) use ($labels): string {
            if (isset($labels[$part])) {
                return $labels[$part];
            }

            if (preg_match('/^[0-9]+$/', $part) === 1) {
                return 'Question '.$part;
            }

            return ucfirst(str_replace('_', ' ', $part));
        }, $parts);

        return implode(' / ', $readable);
    }

    private function displayHistoryValue(mixed $value): string
    {
        if ($value === null || $value === '' || $value === 'null') {
            return 'Vide';
        }

        if (is_bool($value)) {
            return $value ? 'Oui' : 'Non';
        }

        return (string) $value;
    }
}
