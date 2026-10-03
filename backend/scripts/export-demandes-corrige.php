<?php

/**
 * Export ponctuel pour un backend disposant de l'ancien export registre.
 * Copier uniquement ce fichier dans backend/scripts/ sur le serveur.
 * Aucune dépendance aux nouvelles commandes ni aux nouvelles méthodes du service.
 *
 * Depuis backend/ :
 * php scripts/export-demandes-corrige.php "01/09/2026" "30/09/2026"
 * php scripts/export-demandes-corrige.php "01/09/2026" "30/09/2026" "storage/app/export-corrige.xlsx"
 *
 * La date, le certificat et le tri sont corrigés ici ; les autres colonnes,
 * dont W/L, sont calculées par l'export registre déjà installé sur le serveur.
 */

use App\Models\Demande;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;

final class AmhStandaloneDemandeExporter
{
    public function __construct(private object $legacyExporter) {}

    public function export(string $fromInput, string $toInput, string $path): int
    {
        $from = self::parseDate($fromInput);
        $to = self::parseDate($toInput);
        if ($from === null || $to === null) {
            throw new InvalidArgumentException('Dates invalides : utilisez jj/mm/aaaa ou aaaa-mm-jj.');
        }
        if ($to < $from) {
            throw new InvalidArgumentException('La date de fin précède la date de début.');
        }
        $format = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        if (! in_array($format, ['csv', 'xlsx'], true)) {
            throw new InvalidArgumentException('Le fichier doit avoir une extension .csv ou .xlsx.');
        }
        if (! method_exists($this->legacyExporter, 'headers') || ! method_exists($this->legacyExporter, 'row')) {
            throw new RuntimeException('Le service d’export installé ne possède pas les méthodes headers/row du registre.');
        }
        if ($format === 'xlsx' && ! class_exists(Writer::class)) {
            throw new RuntimeException('OpenSpout XLSX indisponible sur ce serveur. Utilisez un fichier .csv.');
        }

        // Ces deux méthodes existaient avant la correction de l'export.
        $headersMethod = new ReflectionMethod($this->legacyExporter, 'headers');
        $rowMethod = new ReflectionMethod($this->legacyExporter, 'row');
        $headers = $headersMethod->invoke($this->legacyExporter);
        if (count($headers) !== 9 || strtoupper($headers[0]) !== 'DATE') {
            throw new RuntimeException('Structure de registre différente de celle du fichier fourni.');
        }

        $directory = dirname($path);
        if (! is_dir($directory) && ! mkdir($directory, 0775, true) && ! is_dir($directory)) {
            throw new RuntimeException('Impossible de créer le dossier : '.$directory);
        }
        $temporary = tempnam($directory, 'amh-export-');
        if ($temporary === false) {
            throw new RuntimeException('Impossible de créer le fichier temporaire dans '.$directory);
        }

        $csv = null;
        $xlsx = null;
        $count = 0;
        try {
            if ($format === 'csv') {
                $csv = fopen($temporary, 'wb');
                if ($csv === false) {
                    throw new RuntimeException('Impossible d’ouvrir le fichier CSV.');
                }
                fwrite($csv, "\xEF\xBB\xBF");
                self::writeCsvRow($csv, $headers);
            } else {
                $xlsx = new Writer;
                $xlsx->openToFile($temporary);
                $xlsx->addRow(Row::fromValues(['REGISTRE DES INSTALLATIONS']));
                $xlsx->addRow(Row::fromValues([]));
                $xlsx->addRow(Row::fromValues($headers));
            }

            $query = Demande::query()
                ->whereDate('date_demande', '>=', $from)
                ->whereDate('date_demande', '<=', $to)
                ->with(['demandeType', 'client', 'vehicule', 'chronotachygraphe', 'interventions', 'latestRejet'])
                ->orderByRaw('SUBSTR(numero_demande, -4) + 0 DESC')
                ->orderByRaw('SUBSTR(numero_demande, 1, LENGTH(numero_demande) - 5) + 0 DESC')
                ->orderByDesc('id');

            // Conserve le tri ODS dans tous les lots, sans chunkById().
            foreach ($query->lazy(500) as $demande) {
                $row = $rowMethod->invoke($this->legacyExporter, $demande);
                $row[0] = $demande->date_demande?->format('d/m/Y') ?? '—';
                $row[1] = self::formatCertificate($demande->numero_certificat ?: $demande->numero_certificat_provisoire);
                if ($csv !== null) {
                    self::writeCsvRow($csv, $row);
                } else {
                    $xlsx->addRow(Row::fromValues($row));
                }
                $count++;
            }

            if (is_resource($csv)) {
                fclose($csv);
                $csv = null;
            }
            if ($xlsx !== null) {
                $xlsx->close();
                $xlsx = null;
            }
            if (! rename($temporary, $path)) {
                throw new RuntimeException('Impossible d’enregistrer le fichier : '.$path);
            }
        } finally {
            if (is_resource($csv)) {
                fclose($csv);
            }
            if ($xlsx !== null) {
                $xlsx->close();
            }
            if (is_file($temporary)) {
                unlink($temporary);
            }
        }

        return $count;
    }

    public static function formatCertificate(mixed $raw): string
    {
        $value = trim(str_replace("\xC2\xA0", ' ', (string) $raw));
        $value = preg_replace('/\s+/u', ' ', $value);
        if ($value === '' || $value === '—') {
            return '—';
        }
        $asterisk = preg_match('/\*\s*$/u', $value) === 1;
        $value = preg_replace('/\s*\*\s*$/u', '', $value);
        if (preg_match('/^CERT[\s_-]*(\d{4})[\s_-]*(\d{4})\s*$/iu', $value, $m)) {
            $value = sprintf('%04d /%s', (int) $m[2], substr($m[1], -2));
        } else {
            $value = preg_replace('/^CERT[\s:._-]*/iu', '', $value);
            if (preg_match('#^(\d+)\s*/\s*(\d{2}|\d{4})$#', $value, $m)) {
                $value = sprintf('%04d /%s', (int) $m[1], substr($m[2], -2));
            } else {
                $value = preg_replace('#/\s*(\d{2})(\d{2})$#', '/$2', $value);
            }
        }

        return $value.($asterisk ? ' *' : '');
    }

    private static function writeCsvRow($handle, array $row): void
    {
        if (fputcsv($handle, $row, ';', '"', '') === false) {
            throw new RuntimeException('Erreur d’écriture du fichier CSV.');
        }
    }

    private static function parseDate(string $input): ?string
    {
        foreach (['d/m/Y', 'Y-m-d'] as $format) {
            $date = DateTimeImmutable::createFromFormat('!'.$format, trim($input));
            if ($date !== false && $date->format($format) === trim($input)) {
                return $date->format('Y-m-d');
            }
        }

        return null;
    }
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__)) {
    if (count($argv) < 3 || count($argv) > 4 || in_array($argv[1] ?? '', ['--help', '-h'], true)) {
        echo "Usage : php scripts/export-demandes-corrige.php \"01/09/2026\" \"30/09/2026\" [\"chemin/export.csv\" ou \"chemin/export.xlsx\"]\n";
        exit(in_array($argv[1] ?? '', ['--help', '-h'], true) ? 0 : 1);
    }

    try {
        $backend = dirname(__DIR__);
        require $backend.'/vendor/autoload.php';
        $app = require $backend.'/bootstrap/app.php';
        $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        $serviceClass = App\Services\DemandeListExportService::class;
        if (! class_exists($serviceClass)) {
            throw new RuntimeException('Le service d’export registre DemandeListExportService est absent de ce backend.');
        }
        $path = $argv[3] ?? $backend.'/storage/app/demandes-export-corrige-'.date('Y-m-d_His').'.csv';
        $exporter = new AmhStandaloneDemandeExporter($app->make($serviceClass));
        $count = $exporter->export($argv[1], $argv[2], $path);
        echo "Export terminé : {$count} demande(s).\nFichier : ".(realpath($path) ?: $path)."\n";
    } catch (Throwable $e) {
        fwrite(STDERR, 'Export impossible : '.$e->getMessage()."\n");
        exit(1);
    }
}
