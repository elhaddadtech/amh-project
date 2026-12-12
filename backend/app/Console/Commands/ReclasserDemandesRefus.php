<?php

namespace App\Console\Commands;

use App\Models\Demande;
use Illuminate\Console\Command;

class ReclasserDemandesRefus extends Command
{
    protected $signature = 'demandes:reclasser-refus
        {--dry-run : Afficher les changements sans modifier la base}
        {--apply : Appliquer les changements}
        {--demande=* : Limiter à un ou plusieurs IDs de demande}';

    protected $description = 'Reclasser les demandes Refus (rejet_categorie=non_conforme) en NOK/Non conforme selon le type des questions repondues.';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $apply = (bool) $this->option('apply');
        $ids = collect($this->option('demande'))
            ->filter(fn ($v) => $v !== null && $v !== '')
            ->map(fn ($v) => (int) $v)
            ->filter(fn ($v) => $v > 0)
            ->values()
            ->all();

        if (!$dryRun && !$apply) {
            $this->warn('Aucun mode selectionne. Utilisez --dry-run pour simuler, ou --apply pour appliquer.');
            return self::INVALID;
        }
        if ($dryRun && $apply) {
            $this->error('Choisir soit --dry-run soit --apply (pas les deux).');
            return self::INVALID;
        }

        $query = Demande::query()
            ->where('statut', 'rejetee')
            ->where('rejet_categorie', 'non_conforme')
            ->with([
                'interventions.conditionsPrealable',
                'interventions.plombagesControle',
                'interventions.controleDisque',
                'interventions.essaisMetrologique',
                'interventions.test1000m',
                'interventions.reponsesQuestions.question',
            ])
            ->orderBy('id');

        if ($ids !== []) {
            $query->whereIn('id', $ids);
        }

        $total = 0;
        $toNok = 0;
        $keepRefus = 0;
        $noSignal = 0;
        $changed = 0;

        $rows = [];
        $query->chunkById(100, function ($demandes) use (&$total, &$toNok, &$keepRefus, &$noSignal, &$changed, &$rows, $dryRun, $apply) {
            foreach ($demandes as $demande) {
                $total++;
                $category = $this->resolveCategory($demande);
                $target = $category === 'nok' ? 'nok' : 'non_conforme';

                if ($category === 'nok') {
                    $toNok++;
                } elseif ($category === 'non_conforme') {
                    $keepRefus++;
                } else {
                    $noSignal++;
                }

                $willChange = $demande->rejet_categorie !== $target;
                if ($willChange) {
                    $changed++;
                    $rows[] = [
                        $demande->id,
                        $demande->code_demande ?? '-',
                        $demande->rejet_categorie ?? '(null)',
                        $target,
                        $category ?? 'aucun_signal',
                    ];
                }

                if ($apply && $willChange) {
                    $old = $demande->rejet_categorie;
                    $demande->rejet_categorie = $target;
                    $demande->save();
                    // Historique leger pour tracabilite.
                    try {
                        $demande->historique()->create([
                            'ancien_statut' => $demande->statut,
                            'nouveau_statut' => $demande->statut,
                            'utilisateur_id' => null,
                            'commentaire' => "Reclassement auto refus->" . ($target === 'nok' ? 'non_conforme(NOK)' : 'refus') . " (ancien rejet_categorie=" . ($old ?? 'null') . ", source=type question).",
                        ]);
                    } catch (\Throwable $e) {
                        // Ne pas bloquer le reclassement si l'historique echoue.
                    }
                }
            }
        });

        if ($rows !== []) {
            $this->table(['ID', 'Code', 'Ancien rejet_categorie', 'Nouveau', 'Signal'], array_slice($rows, 0, 100));
            if (count($rows) > 100) {
                $this->line('... ' . (count($rows) - 100) . ' autres lignes non affichees.');
            }
        }

        $this->newLine();
        $this->info('Total demandes Refus (rejet_categorie=non_conforme) analysees: ' . $total);
        $this->info('-> Classement NOK (Non conforme, rejet_categorie=nok): ' . $toNok);
        $this->info('-> Reste Refus (rejet_categorie=non_conforme): ' . $keepRefus);
        $this->info('-> Aucun signal bloqueur detecte (reste Refus): ' . $noSignal);
        $this->info('Changements ' . ($apply ? 'appliques' : 'detectes') . ': ' . $changed);

        if ($dryRun) {
            $this->warn('Dry-run: aucune modification en base. Relancer avec --apply pour appliquer.');
        }

        return self::SUCCESS;
    }

    /**
     * Determine la categorie cible selon les reponses/questions existantes.
     * Retourne: 'nok' | 'non_conforme' | null
     */
    private function resolveCategory(Demande $demande): ?string
    {
        $hasNokQuestion = false;
        $hasRefusQuestion = false;
        $hasOtherBlocking = false;
        $hasAnyIntervention = $demande->interventions->isNotEmpty();

        foreach ($demande->interventions as $intervention) {
            // Use the model logic first (keeps parity with runtime behavior).
            $cat = $intervention->blockingRejetCategory();
            if ($cat === 'nok') {
                $hasNokQuestion = true;
            } elseif ($cat === 'non_conforme') {
                // Could be a refus-type question or another blocking control.
                // Distinguish question-based refus from other blocking signals.
                $questionCat = $this->questionSignal($intervention);
                if ($questionCat === 'nok') {
                    $hasNokQuestion = true;
                } elseif ($questionCat === 'refus') {
                    $hasRefusQuestion = true;
                } else {
                    $hasOtherBlocking = true;
                }
            } else {
                // No blocking signal from model; still inspect raw answers for explicit NOKs.
                $questionCat = $this->questionSignal($intervention);
                if ($questionCat === 'nok') {
                    $hasNokQuestion = true;
                } elseif ($questionCat === 'refus') {
                    $hasRefusQuestion = true;
                }
            }
        }

        if ($hasNokQuestion) {
            return 'nok';
        }
        if ($hasRefusQuestion || $hasOtherBlocking) {
            return 'non_conforme';
        }

        // Fallback: if no intervention/signal, keep current bucket.
        return $hasAnyIntervention ? null : null;
    }

    /**
     * @return 'nok'|'refus'|null
     */
    private function questionSignal($intervention): ?string
    {
        $hasNok = false;
        $hasRefus = false;
        foreach ($intervention->reponsesQuestions as $rep) {
            $q = $rep->question;
            $isNok = $rep->reponse_ok_nok === false;
            if (!$isNok) {
                continue;
            }
            $oblig = (bool) ($q?->obligatoire ?? true);
            if (!$oblig) {
                continue;
            }
            $type = strtolower(trim((string) ($q?->type ?? 'refus')));
            if ($type === 'nok') {
                $hasNok = true;
            } else {
                $hasRefus = true;
            }
        }
        if ($hasNok) return 'nok';
        if ($hasRefus) return 'refus';
        return null;
    }
}
