<?php

namespace App\Console\Commands;

use App\Models\Demande;
use App\Services\DocumentNumeroSequenceService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class FixerNumerosDemandesCommand extends Command
{
    protected $signature = 'requests:fix-numbers
                            {--from= : Date de début de période (AAAA-MM-JJ), obligatoire}
                            {--to= : Date de fin de période (AAAA-MM-JJ), obligatoire}
                            {--dry-run : Simule et affiche le détail, sans aucune écriture}
                            {--execute : Applique les corrections dans une transaction}';

    protected $description = "Recalcule les numéros (demande, ODS, rapport, fiche, certificat) dans l'ordre chronologique de date_demande sur une période.";

    public function handle(): int
    {
        $from = $this->parseDate((string) $this->option('from'));
        $to = $this->parseDate((string) $this->option('to'));

        if ($from === null || $to === null) {
            $this->error('Options --from et --to obligatoires, format AAAA-MM-JJ.');

            return self::FAILURE;
        }

        if ($to->lt($from)) {
            $this->error('La date --to précède la date --from.');

            return self::FAILURE;
        }

        $dryRun = (bool) $this->option('dry-run');
        $execute = (bool) $this->option('execute');

        if ($dryRun && $execute) {
            $this->error('Options --dry-run et --execute incompatibles. Choisissez l\'une des deux.');

            return self::FAILURE;
        }

        if (! $dryRun && ! $execute) {
            $dryRun = true;
        }

        $rows = Demande::query()
            ->whereNotNull('date_demande')
            ->whereBetween('date_demande', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->with('demandeType')
            ->orderBy('date_demande')
            ->orderBy('id')
            ->get();

        $this->info(sprintf(
            'Période : %s → %s — %d demande(s) trouvée(s).',
            $from->format('d/m/Y'),
            $to->format('d/m/Y'),
            $rows->count(),
        ));

        if ($rows->isEmpty()) {
            $this->warn('Aucune demande sur cette période. Rien à faire.');

            return self::SUCCESS;
        }

        $plans = $this->buildPlans($rows, $from);

        foreach ($plans as $plan) {
            $this->renderPlan($plan);
        }

        $this->newLine();
        $this->renderTotals($plans);

        if ($dryRun) {
            $this->newLine();
            $this->components->info('Simulation terminée — aucune écriture. Relancez avec --execute pour appliquer.');

            return self::SUCCESS;
        }

        $conflict = $this->detectNumeroDemandeConflict($plans, $rows);
        if ($conflict !== null) {
            $this->error($conflict);

            return self::FAILURE;
        }

        $tmp = $this->checkTmpCollision();
        if ($tmp !== null) {
            $this->error($tmp);

            return self::FAILURE;
        }

        $this->applyPlans($plans);

        return self::SUCCESS;
    }

    private function buildPlans($rows, $from): array
    {
        $plans = [];

        foreach ($this->sequences() as $seq) {
            $eligible = $rows->filter(fn (Demande $d) => $this->matchesBucket($seq, $d));
            $withValue = $eligible->filter(fn (Demande $d) => $this->hasValue($d, $seq['column']));
            $skipped = $eligible->count() - $withValue->count();

            $plan = [
                'seq' => $seq,
                'skipped' => $skipped,
                'years' => [],
            ];

            foreach ($withValue->groupBy(fn (Demande $d) => (int) $d->date_demande->format('Y')) as $year => $yearRows) {
                $year = (int) $year;
                $reference = $this->resolveReference($seq, $year, $from);
                $seqNum = $reference['ref'];

                $assignments = [];
                $changes = [];

                foreach ($yearRows as $demande) {
                    $seqNum++;
                    $new = $seq['format']($seqNum, $year);
                    $old = (string) $demande->{$seq['column']};

                    $assignments[] = [
                        'id' => $demande->id,
                        'new' => $new,
                    ];

                    if ($old !== $new) {
                        $changes[] = [
                            'id' => $demande->id,
                            'date' => $demande->date_demande->format('d/m/Y H:i'),
                            'old' => $old,
                            'new' => $new,
                        ];
                    }
                }

                $plan['years'][] = [
                    'year' => $year,
                    'ref' => $reference['ref'],
                    'start' => $reference['ref'] + 1,
                    'last' => $seqNum,
                    'total' => $yearRows->count(),
                    'warning' => $reference['warning'],
                    'assignments' => $assignments,
                    'changes' => $changes,
                ];
            }

            $plans[] = $plan;
        }

        return $plans;
    }

    private function renderPlan(array $plan): void
    {
        $seq = $plan['seq'];

        $this->newLine();
        $this->components->info($seq['label'].'  (colonne '.$seq['column'].')');

        if ($plan['skipped'] > 0) {
            $this->line(sprintf('   %d demande(s) sans numéro dans la colonne — laissées intactes.', $plan['skipped']));
        }

        if ($plan['years'] === []) {
            $this->line('   Aucune demande concernée.');

            return;
        }

        foreach ($plan['years'] as $block) {
            $this->line(sprintf('   Année %d', $block['year']));
            $this->line(sprintf('     Dernier numéro avant période : %d', $block['ref']));
            $this->line(sprintf('     Numéro de départ calculé      : %d', $block['start']));
            $this->line(sprintf('     Dernier numéro attribué        : %d', $block['last']));
            $this->line(sprintf('     Demandes concernées           : %d', $block['total']));
            $this->line(sprintf('     Changements                   : %d', count($block['changes'])));

            if ($block['warning'] !== null) {
                $this->warn('     '.$block['warning']);
            }

            foreach ($block['changes'] as $change) {
                $this->line(sprintf(
                    '       #%d  %s  %s → %s',
                    $change['id'],
                    $change['date'],
                    $change['old'],
                    $change['new'],
                ));
            }
        }
    }

    private function renderTotals(array $plans): void
    {
        $this->newLine();
        $rows = [];

        foreach ($plans as $plan) {
            $changes = 0;
            foreach ($plan['years'] as $block) {
                $changes += count($block['changes']);
            }
            $rows[] = [$plan['seq']['label'], $plan['seq']['column'], $changes];
        }

        $this->table(['Séquence', 'Colonne', 'Changements'], $rows);
    }

    private function applyPlans(array $plans): void
    {
        $applied = 0;

        DB::transaction(function () use ($plans, &$applied): void {
            foreach ($plans as $plan) {
                $column = $plan['seq']['column'];

                if ($column !== 'numero_demande') {
                    continue;
                }

                foreach ($plan['years'] as $block) {
                    foreach ($block['assignments'] as $assignment) {
                        Demande::query()->whereKey($assignment['id'])->update([
                            'numero_demande' => sprintf('TMP-%08d', $assignment['id']),
                        ]);
                    }
                }
            }

            foreach ($plans as $plan) {
                $column = $plan['seq']['column'];

                foreach ($plan['years'] as $block) {
                    foreach ($block['assignments'] as $assignment) {
                        Demande::query()->whereKey($assignment['id'])->update([
                            $column => $assignment['new'],
                        ]);
                        $applied++;
                    }
                }
            }

            $this->resyncCounters($plans);
        });

        $this->newLine();
        $this->components->info(sprintf(
            'Terminé — %d numéro(s) réattribué(s) dans une transaction.',
            $applied,
        ));
    }

    private function resyncCounters(array $plans): void
    {
        foreach ($plans as $plan) {
            $seq = $plan['seq'];

            if ($seq['counter'] === 'demande') {
                foreach ($plan['years'] as $block) {
                    $current = DocumentNumeroSequenceService::lastAllocatedDemande($block['year']);
                    DocumentNumeroSequenceService::setLastNumDemande($block['year'], max($current, $block['last']));
                }

                continue;
            }

            foreach ($plan['years'] as $block) {
                $current = DocumentNumeroSequenceService::lastAllocated(
                    $seq['counter'],
                    $block['year'],
                    DocumentNumeroSequenceService::BUCKET_GLOBAL,
                );
                DocumentNumeroSequenceService::setLastNum(
                    $seq['counter'],
                    $block['year'],
                    max($current, $block['last']),
                    DocumentNumeroSequenceService::BUCKET_GLOBAL,
                );
            }
        }
    }

    private function resolveReference(array $seq, int $year, $from): array
    {
        $candidates = Demande::query()
            ->whereNotNull('date_demande')
            ->where('date_demande', '<', $from)
            ->whereYear('date_demande', $year)
            ->whereNotNull($seq['column'])
            ->with('demandeType')
            ->orderBy('date_demande')
            ->orderBy('id')
            ->get();

        $ref = 0;
        $max = 0;
        $lastRow = null;

        foreach ($candidates as $demande) {
            if (! $this->matchesBucket($seq, $demande)) {
                continue;
            }

            $value = $this->parseSequence($seq, (string) $demande->{$seq['column']}, $year);
            $max = max($max, $value);
            $lastRow = $demande;
        }

        if ($lastRow !== null) {
            $ref = $this->parseSequence($seq, (string) $lastRow->{$seq['column']}, $year);
        }

        $warning = null;
        if ($max > $ref) {
            $warning = sprintf(
                'Garde-fou collision : la demande la plus récente avant la période porte %d, mais une demande plus ancienne porte %d. La valeur %d est retenue pour éviter un doublon.',
                $ref,
                $max,
                $max,
            );
            $ref = $max;
        }

        return ['ref' => $ref, 'warning' => $warning];
    }

    private function detectNumeroDemandeConflict(array $plans, $rows): ?string
    {
        $plan = null;
        foreach ($plans as $candidate) {
            if ($candidate['seq']['column'] === 'numero_demande') {
                $plan = $candidate;
                break;
            }
        }

        if ($plan === null) {
            return null;
        }

        $newValues = [];
        $inPeriod = [];

        foreach ($plan['years'] as $block) {
            foreach ($block['assignments'] as $assignment) {
                $newValues[] = $assignment['new'];
                $inPeriod[] = $assignment['id'];
            }
        }

        if ($newValues === []) {
            return null;
        }

        $outside = Demande::query()
            ->whereIn('numero_demande', $newValues)
            ->whereNotIn('id', $inPeriod)
            ->pluck('numero_demande');

        if ($outside->isEmpty()) {
            return null;
        }

        return sprintf(
            "Collision sur numero_demande : %d nouveau(x) numéro(s) sont déjà portés par des demandes hors période (%s). Aucune écriture effectuée. Élargissez la période ou traitez ces demandes d'abord.",
            $outside->count(),
            $outside->take(10)->implode(', '),
        );
    }

    private function checkTmpCollision(): ?string
    {
        $exists = Demande::query()
            ->where('numero_demande', 'like', 'TMP-%')
            ->exists();

        return $exists
            ? 'Des numéro_demande en préfixe TMP- existent déjà. Nettoyez-les avant de relancer. Aucune écriture effectuée.'
            : null;
    }

    private function matchesBucket(array $seq, Demande $demande): bool
    {
        $bucket = $seq['bucket'];

        if ($bucket === null) {
            return true;
        }

        $isVp = $demande->isVpPrestationSeule();

        return $bucket === 'vp_seul' ? $isVp : ! $isVp;
    }

    private function hasValue(Demande $demande, string $column): bool
    {
        return filled(trim((string) ($demande->{$column} ?? '')));
    }

    private function parseSequence(array $seq, string $value, int $year): int
    {
        return $seq['parse']($value, $year);
    }

    private function sequences(): array
    {
        return [
            [
                'key' => 'demande',
                'label' => 'Numéro de demande',
                'column' => 'numero_demande',
                'bucket' => null,
                'counter' => 'demande',
                'format' => fn (int $seq, int $year) => sprintf('%04d/%d', $seq, $year),
                'parse' => fn (string $value, int $year) => DocumentNumeroSequenceService::sequenceFromOrdreServiceNumero($value, $year),
            ],
            [
                'key' => 'ordre_service',
                'label' => 'Numéro ODS (Ordre de Service)',
                'column' => 'numero_ordre_service',
                'bucket' => null,
                'counter' => DocumentNumeroSequenceService::TYPE_ORDRE_SERVICE,
                'format' => fn (int $seq, int $year) => sprintf('%04d/%d', $seq, $year),
                'parse' => fn (string $value, int $year) => DocumentNumeroSequenceService::sequenceFromOrdreServiceNumero($value, $year),
            ],
            [
                'key' => 'rapport_verification',
                'label' => 'Numéro rapport de vérification',
                'column' => 'numero_rapport_verification',
                'bucket' => null,
                'counter' => DocumentNumeroSequenceService::TYPE_RAPPORT_VERIFICATION,
                'format' => fn (int $seq, int $year) => sprintf('RV- %04d /%d', $seq, $year),
                'parse' => fn (string $value, int $year) => DocumentNumeroSequenceService::sequenceFromRapportStyleNumero($value, $year),
            ],
            [
                'key' => 'fiche_intervention_vai',
                'label' => 'Numéro fiche intervention (Installation + VAI)',
                'column' => 'numero_fiche_intervention',
                'bucket' => 'vai_et_installation',
                'counter' => DocumentNumeroSequenceService::TYPE_FICHE_INTERVENTION_VAI,
                'format' => fn (int $seq, int $year) => sprintf('RV- %04d /%d', $seq, $year),
                'parse' => fn (string $value, int $year) => DocumentNumeroSequenceService::sequenceFromRapportStyleNumero($value, $year),
            ],
            [
                'key' => 'fiche_intervention_vp',
                'label' => 'Numéro fiche intervention VP',
                'column' => 'numero_fiche_intervention',
                'bucket' => 'vp_seul',
                'counter' => DocumentNumeroSequenceService::TYPE_FICHE_INTERVENTION_VP,
                'format' => fn (int $seq, int $year) => sprintf('RV- %04d /%d', $seq, $year),
                'parse' => fn (string $value, int $year) => DocumentNumeroSequenceService::sequenceFromRapportStyleNumero($value, $year),
            ],
            [
                'key' => 'certificat_installation',
                'label' => 'Numéro certificat installation',
                'column' => 'numero_certificat',
                'bucket' => 'vai_et_installation',
                'counter' => DocumentNumeroSequenceService::TYPE_CERTIFICAT_INSTALLATION,
                'format' => fn (int $seq, int $year) => sprintf('CERT- %04d /%d', $seq, $year),
                'parse' => fn (string $value, int $year) => DocumentNumeroSequenceService::sequenceFromCertificatStyleNumero($value, $year),
            ],
            [
                'key' => 'certificat_vp',
                'label' => 'Numéro certificat VP',
                'column' => 'numero_certificat',
                'bucket' => 'vp_seul',
                'counter' => DocumentNumeroSequenceService::TYPE_CERTIFICAT_VP,
                'format' => fn (int $seq, int $year) => sprintf('CERT- %04d /%d', $seq, $year),
                'parse' => fn (string $value, int $year) => DocumentNumeroSequenceService::sequenceFromCertificatStyleNumero($value, $year),
            ],
        ];
    }

    private function parseDate(string $input): ?\Illuminate\Support\Carbon
    {
        $input = trim($input);

        if ($input === '') {
            return null;
        }

        try {
            return \Illuminate\Support\Carbon::createFromFormat('!Y-m-d', $input)->startOfDay();
        } catch (\Throwable $e) {
            return null;
        }
    }
}
