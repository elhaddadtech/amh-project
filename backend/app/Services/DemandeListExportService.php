<?php

namespace App\Services;

use App\Models\Demande;
use Illuminate\Database\Eloquent\Builder;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\CellAlignment;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\CSV\Options as CsvOptions;
use OpenSpout\Writer\CSV\Writer as CsvWriter;
use OpenSpout\Writer\XLSX\Options;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DemandeListExportService
{
    private const CHUNK_SIZE = 500;

    public function applyListOrdering(Builder $query, ?string $priorityOrderRaw = null): Builder
    {
        // Même tri que le tableau : année puis séquence ODS décroissantes.
        $query = $query->reorder();

        if ($priorityOrderRaw !== null && $priorityOrderRaw !== '') {
            $query->orderByRaw($priorityOrderRaw);
        }

        return $query
            ->orderByRaw('SUBSTR(numero_demande, -4) + 0 DESC')
            ->orderByRaw('SUBSTR(numero_demande, 1, LENGTH(numero_demande) - 5) + 0 DESC')
            ->orderByDesc('id');
    }

    public function streamXlsx(Builder $query): StreamedResponse
    {
        $filename = 'registre-installations-'.now()->format('Y-m-d_His').'.xlsx';

        return new StreamedResponse(function () use ($query): void {
            $this->writeFile($query, 'php://output', 'xlsx');
        }, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'max-age=0, no-cache, no-store, must-revalidate',
            'Pragma' => 'no-cache',
        ]);
    }

    public function writeFile(Builder $query, string $path, string $format = 'csv'): int
    {
        if (! in_array($format, ['csv', 'xlsx'], true)) {
            throw new \InvalidArgumentException('Format d’export invalide : csv ou xlsx.');
        }

        $headers = $this->headers();
        if ($format === 'xlsx') {
            $options = new Options;
            $options->mergeCells(0, 1, count($headers) - 1, 1);
            $writer = new Writer($options);
        } else {
            // UTF-8 avec BOM et séparateur ; pour Excel en français.
            $writer = new CsvWriter(new CsvOptions(FIELD_DELIMITER: ';'));
        }

        $query = $this->applyListOrdering(clone $query)->with([
            'demandeType', 'client', 'vehicule', 'chronotachygraphe', 'interventions', 'latestRejet',
        ]);
        $writer->openToFile($path);
        $count = 0;

        try {
            if ($format === 'xlsx') {
                $titleStyle = (new Style)->withFontBold(true)->withFontSize(14)->withCellAlignment(CellAlignment::CENTER);
                $writer->addRow(Row::fromValuesWithStyle(['REGISTRE DES INSTALLATIONS'], $titleStyle));
                $writer->addRow(Row::fromValues([]));
                $headerStyle = (new Style)->withFontBold(true)->withCellAlignment(CellAlignment::CENTER);
                $writer->addRow(Row::fromValuesWithStyle($headers, $headerStyle));
            } else {
                $writer->addRow(Row::fromValues($headers));
            }

            // lazy() conserve le tri métier sur tous les lots, contrairement à chunkById().
            foreach ($query->lazy(self::CHUNK_SIZE) as $demande) {
                $writer->addRow(Row::fromValues($this->row($demande)));
                $count++;
            }
        } finally {
            $writer->close();
        }

        return $count;
    }

    /**
     * @return list<string>
     */
    private function headers(): array
    {
        return [
            'DATE',
            'N D\'ORDRE INTERVENTION',
            'Type de l\'intervention',
            'NOM PROPRIETAIRE',
            'immatriculation',
            'NUMERO MA',
            'N° SERIE',
            'Caractéristique du véhicule W (tr/km ou imp/km)',
            'Circonférence L',
        ];
    }

    /**
     * @return list<string|int|float|null>
     */
    private function row(Demande $demande): array
    {
        $demande->loadMissing(['demandeType', 'client', 'vehicule', 'chronotachygraphe', 'interventions', 'latestRejet']);

        return [
            $this->dateCell($demande->date_demande),
            $this->certificatNumeroColonne($demande),
            $this->prestationLabel($demande),
            $this->cell($demande->vehicule?->proprietaire),
            $this->cell($demande->vehicule?->immatriculation),
            $this->cell($demande->chronotachygraphe?->numero_homologation),
            $this->cell($demande->chronotachygraphe?->numero_serie),
            ...$this->rapportMetrologieCells($demande),
        ];
    }

    private function certificatNumeroColonne(Demande $demande): string
    {
        // Même priorité que certificatColonneListe() dans DemandesPage.vue.
        $raw = $demande->numero_certificat ?: $demande->numero_certificat_provisoire;

        if ($raw === null || $raw === '') {
            return '—';
        }

        $hasAsterisk = preg_match('/\*\s*$/u', $raw) === 1;
        if ($hasAsterisk) {
            $raw = preg_replace('/\s*\*\s*$/u', '', $raw);
        }

        $formatted = mb_strtoupper(Demande::formatCertificatNumeroPourAffichage($raw));

        return $hasAsterisk ? $formatted.' *' : $formatted;
    }

    /**
     * W / L : mêmes valeurs corrigées que le rapport de vérification
     * (valeurs saisies par le rôle vérificateur).
     *
     * @return list<string>
     */
    private function rapportMetrologieCells(Demande $demande): array
    {
        if (! $demande->supportsRapportVerification()) {
            return ['—', '—'];
        }

        try {
            $p = app(DemandeReportPayloadInvoker::class)->rapportVerificationForDisplay($demande);
        } catch (\Throwable) {
            return ['—', '—'];
        }

        $controles = is_array($p['controles'] ?? null) ? $p['controles'] : [];

        return [
            $this->rapportMetrologieLigne($controles['coefficient_w'] ?? null, 'w_cor'),
            $this->rapportMetrologieLigne($controles['circonference'] ?? null, 'l_cor'),
        ];
    }

    private function rapportMetrologieLigne(mixed $block, string $corKey): string
    {
        if (! is_array($block)) {
            return '—';
        }
        $v = $block[$corKey] ?? null;
        if ($v === null || $v === '' || $v === '—') {
            return '—';
        }

        return $this->cell($v);
    }

    private function prestationLabel(Demande $demande): string
    {
        $codes = $demande->effectivePrestationCodes();
        if ($codes === []) {
            $code = strtolower(trim((string) ($demande->demandeType?->code ?? '')));
            if ($code === 'installation') {
                return 'INSTALLATION';
            }
            if ($code === 'vai') {
                return 'VAI';
            }
            if ($code === 'vp') {
                return 'VP';
            }
            $lib = trim((string) ($demande->demandeType?->libelle ?? ''));

            return $lib !== '' ? mb_strtoupper($lib) : '—';
        }

        $hasInst = in_array('installation', $codes, true);
        $hasVai = in_array('vai', $codes, true);
        if ($hasInst && $hasVai) {
            return 'INSTALLATION + VAI';
        }

        $parts = [];
        foreach ($codes as $c) {
            $parts[] = match ($c) {
                'installation' => 'INSTALLATION',
                'vai' => 'VAI',
                'vp' => 'VP',
                default => strtoupper($c),
            };
        }

        return implode(' + ', $parts);
    }

    private function dateCell(mixed $value): string
    {
        if ($value === null) {
            return '—';
        }
        try {
            if ($value instanceof \DateTimeInterface) {
                return mb_strtoupper($value->format('d/m/Y'));
            }

            return mb_strtoupper(\Carbon\Carbon::parse((string) $value)->format('d/m/Y'));
        } catch (\Throwable) {
            return '—';
        }
    }

    private function cell(mixed $value): string
    {
        if ($value === null) {
            return '—';
        }
        $s = trim((string) $value);

        return $s !== '' ? mb_strtoupper($s) : '—';
    }
}
