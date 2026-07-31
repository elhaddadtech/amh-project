<?php

namespace App\Services;

use App\Models\Demande;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DemandeListExportService
{
    private const CHUNK_SIZE = 500;

    public function streamXlsx(Builder $query, User $user, bool $useFifoOrdering): StreamedResponse
    {
        $headers = $this->headers();
        $filename = 'demandes-export-'.now()->format('Y-m-d_His').'.xlsx';

        if ($useFifoOrdering) {
            $query->reorder()
                ->orderByRaw('COALESCE(date_demande, created_at) ASC')
                ->orderBy('id');
        } else {
            $query->reorder()->orderByDesc('id');
        }

        return new StreamedResponse(function () use ($query, $headers): void {
            $writer = new Writer;
            $writer->openToFile('php://output');
            $writer->addRow(Row::fromValues($headers));

            $query->chunkById(self::CHUNK_SIZE, function ($demandes) use ($writer): void {
                foreach ($demandes as $demande) {
                    if (! $demande instanceof Demande) {
                        continue;
                    }
                    $writer->addRow(Row::fromValues($this->row($demande)));
                }
            }, 'id');

            $writer->close();
        }, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'max-age=0, no-cache, no-store, must-revalidate',
            'Pragma' => 'no-cache',
        ]);
    }

    /**
     * @return list<string>
     */
    private function headers(): array
    {
        return [
            'N° ODS',
            'N° Certificat',
            'N° Rapport vérification',
            'Date demande',
            'Type prestation',
            'Immatriculation',
            'Société',
            'Marque véhicule',
            'Client',
            'Circonférence L',
            'Coefficient W',
            'Constante K',
            'Dimension des pneus',
            'Motif rejet',
            'Date fin traitement',
        ];
    }

    /**
     * @return list<string|int|float|null>
     */
    private function row(Demande $demande): array
    {
        $demande->loadMissing(['demandeType', 'client', 'vehicule', 'latestRejet']);

        return [
            Demande::formatNumeroAnneeCourtePourAffichage($demande->numero_demande),
            $this->certificatColonne($demande),
            Demande::formatNumeroAnneeCourtePourAffichage($demande->numero_rapport_verification),
            $this->dateCell($demande->date_demande),
            $this->prestationLabel($demande),
            $this->cell($demande->vehicule?->immatriculation),
            $this->cell($demande->vehicule?->proprietaire),
            $this->cell($demande->vehicule?->marque),
            $this->cell($demande->client?->nom),
            ...$this->rapportMetrologieCells($demande),
            $this->cell($demande->latestRejet?->description),
            $this->dateCell($demande->date_fin_traitement),
        ];
    }

    /**
     * L / W / K + dimension pneus : mêmes valeurs que le rapport de vérification
     * (valeurs saisies par le rôle vérificateur).
     *
     * @return list<string>
     */
    private function rapportMetrologieCells(Demande $demande): array
    {
        if (! $demande->supportsRapportVerification()) {
            return ['—', '—', '—', '—'];
        }

        try {
            $p = app(DemandeReportPayloadInvoker::class)->rapportVerificationForDisplay($demande);
        } catch (\Throwable) {
            return ['—', '—', '—', '—'];
        }

        $controles = is_array($p['controles'] ?? null) ? $p['controles'] : [];
        $pneus = is_array($p['pneus'] ?? null) ? $p['pneus'] : [];

        return [
            $this->rapportMetrologieLigne('L', $controles['circonference'] ?? null, 'l_cor', ' mm'),
            $this->rapportMetrologieLigne('W', $controles['coefficient_w'] ?? null, 'w_cor', ' imp/km'),
            $this->rapportMetrologieLigne('K', $controles['constante_k'] ?? null, 'k_cor', ' imp/km'),
            $this->cell($pneus['dimension'] ?? null),
        ];
    }

    private function rapportMetrologieLigne(string $label, mixed $block, string $corKey, string $unit): string
    {
        if (! is_array($block)) {
            return '—';
        }
        $v = $block[$corKey] ?? null;
        if ($v === null || $v === '' || $v === '—') {
            return '—';
        }

        return $label.'='.$v.$unit;
    }

    private function certificatColonne(Demande $demande): string
    {
        $raw = $demande->numero_certificat;
        if ($raw === null || trim((string) $raw) === '') {
            return '—';
        }

        return Demande::formatCertificatNumeroPourAffichage($raw);
    }

    private function prestationLabel(Demande $demande): string
    {
        $codes = $demande->effectivePrestationCodes();
        if ($codes === []) {
            $code = strtolower(trim((string) ($demande->demandeType?->code ?? '')));
            if ($code === 'installation') {
                return 'Installation';
            }
            if ($code === 'vai') {
                return 'VAI';
            }
            if ($code === 'vp') {
                return 'VP';
            }
            $lib = trim((string) ($demande->demandeType?->libelle ?? ''));

            return $lib !== '' ? $lib : '—';
        }

        $hasInst = in_array('installation', $codes, true);
        $hasVai = in_array('vai', $codes, true);
        if ($hasInst && $hasVai) {
            return 'Installation + VAI';
        }

        $parts = [];
        foreach ($codes as $c) {
            $parts[] = match ($c) {
                'installation' => 'Installation',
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
                return $value->format('d/m/Y');
            }

            return \Carbon\Carbon::parse((string) $value)->format('d/m/Y');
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

        return $s !== '' ? $s : '—';
    }
}
