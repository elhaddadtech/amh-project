<?php

namespace App\Console\Commands;

use App\Models\Demande;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Renumérotation des fiches RV / CERT par année et parcours (Installation+VAI | VP seule),
 * dans l’ordre chronologique de validation (date_fin_traitement, puis id).
 */
class RenumeroterDocumentsDemandesCommand extends Command
{
    protected $signature = 'demandes:renumeroter-documents
                            {--execute : Appliquer les mises à jour (sans cette option : simulation uniquement)}
                            {--only=all : Colonne à traiter : certificat | fiche | all}';

    protected $description = 'Recalcule les numéros CERT / RV (fiche VAI ou VP) par année et parcours (ordre validation).';

    public function handle(): int
    {
        $only = strtolower(trim((string) $this->option('only')));
        if (! in_array($only, ['all', 'certificat', 'fiche', 'rapport'], true)) {
            $this->error('Option --only invalide (all, certificat, fiche).');

            return self::FAILURE;
        }

        if ($only === 'rapport') {
            $this->warn('Option --rapport obsolète : utilisez --only=fiche.');
            $only = 'fiche';
        }

        $dryRun = ! $this->option('execute');

        if ($dryRun) {
            $this->warn('Mode SIMULATION — aucune écriture. Ajoutez --execute pour appliquer.');
        }

        $totalChanges = 0;

        if (in_array($only, ['all', 'certificat'], true)) {
            $totalChanges += $this->resequenceColumn(
                'numero_certificat',
                fn (int $seq, int $year) => sprintf('CERT- %04d /%d', $seq, $year),
                $dryRun,
                fn (Demande $d) => $d->isVpPrestationSeule() ? 'vp_seul' : 'vai_et_installation',
            );
        }

        if (in_array($only, ['all', 'fiche'], true)) {
            $totalChanges += $this->resequenceColumn(
                'numero_fiche_intervention',
                fn (int $seq, int $year) => sprintf('RV- %04d /%d', $seq, $year),
                $dryRun,
                fn (Demande $d) => $d->isVpPrestationSeule() ? 'vp_seul' : 'vai_et_installation',
            );
        }

        if (in_array($only, ['all', 'rapport'], true)) {
            $totalChanges += $this->resequenceColumn(
                'numero_rapport_verification',
                fn (int $seq, int $year) => sprintf('RV- %04d /%d', $seq, $year),
                $dryRun,
                fn (Demande $d) => $d->supportsRapportVerification() ? 'rapport' : 'ignore',
            );
        }

        $this->newLine();
        if ($dryRun) {
            $this->info("Simulation terminée — {$totalChanges} ligne(s) seraient modifiée(s).");
        } else {
            $this->info("Terminé — {$totalChanges} mise(s) à jour effectuée(s).");
        }

        return self::SUCCESS;
    }

    private function resequenceColumn(string $column, callable $format, bool $dryRun, ?callable $bucketResolver = null): int
    {
        $this->newLine();
        $this->components->info($column);

        $demandes = Demande::query()
            ->where('statut', 'validee')
            ->whereNotNull($column)
            ->orderBy('date_fin_traitement')
            ->orderBy('id')
            ->get();

        if ($demandes->isEmpty()) {
            $this->line('  Aucune demande concernée.');

            return 0;
        }

        $groups = $demandes->groupBy(function (Demande $d) use ($bucketResolver) {
            $bucket = $bucketResolver ? $bucketResolver($d) : $d->prestationBucket();

            return $d->yearForDocumentNumerotation().'|'.$bucket;
        });

        $changes = [];

        foreach ($groups as $groupKey => $rows) {
            /** @var \Illuminate\Support\Collection<int, Demande> $rows */
            $sorted = $rows->sortBy(fn (Demande $d) => $this->sortStamp($d));

            $year = (int) explode('|', (string) $groupKey)[0];
            $bucket = explode('|', (string) $groupKey, 2)[1] ?? '';

            $seq = 0;
            foreach ($sorted as $d) {
                $seq++;
                $newVal = $format($seq, $year);
                $oldVal = (string) ($d->{$column} ?? '');
                if ($oldVal !== $newVal) {
                    $changes[] = [
                        'id' => $d->id,
                        'old' => $oldVal,
                        'new' => $newVal,
                        'year' => $year,
                        'bucket' => $bucket,
                    ];
                }
            }
        }

        if ($changes === []) {
            $this->line('  Aucun changement nécessaire (déjà cohérents).');

            return 0;
        }

        foreach ($changes as $c) {
            $this->line(sprintf(
                '  #%d [%s / %s] %s → %s',
                $c['id'],
                $c['year'],
                $c['bucket'],
                $c['old'],
                $c['new'],
            ));
        }

        if ($dryRun) {
            return count($changes);
        }

        DB::transaction(function () use ($column, $changes): void {
            foreach ($changes as $c) {
                Demande::query()->whereKey($c['id'])->update([$column => $c['new']]);
            }
        });

        return count($changes);
    }

    private function sortStamp(Demande $d): array
    {
        $t = $d->date_fin_traitement ?? $d->date_demande ?? $d->created_at;

        return [$t ? $t->getTimestamp() : 0, $d->id];
    }
}
