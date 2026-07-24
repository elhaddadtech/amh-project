<?php

namespace App\Console\Commands;

use App\Services\DocumentNumeroSequenceService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

/**
 * Initialise ou ajuste les compteurs de numérotation pour un centre déjà en activité.
 *
 * Saisir le DERNIER numéro déjà utilisé sur papier / ancien système ;
 * le prochain document généré sera last_num + 1.
 */
class ConfigurerNumerosDocumentsCommand extends Command
{
    protected $signature = 'numeros:configurer
                            {--annee= : Année civile (défaut : année en cours)}
                            {--liste : Afficher l\'état actuel sans modifier}
                            {--demande= : Dernier n° demande déjà utilisé (ex. 901 pour 0901/2026)}
                            {--ordre-service= : Dernier n° ordre de service déjà utilisé}
                            {--rapport-verification= : Dernier n° rapport EN-VER-01 déjà utilisé (Installation+VAI et VP)}
                            {--fiche-intervention-vai= : Dernier n° fiche intervention VAI EN-VER-03 (installation + VAI)}
                            {--fiche-intervention-vp= : Dernier n° fiche intervention VP EN-VER-12 (VP seule)}
                            {--certificat-vp= : Dernier n° certificat VP déjà utilisé}
                            {--certificat-installation= : Dernier n° certificat installation/VAI déjà utilisé}
                            {--enregistrer-config : Écrire les valeurs dans config/document_sequences.php}
                            {--forcer : Appliquer la valeur saisie même si la base contient un numéro plus élevé}
                            {--interactif : Poser les questions une par une (défaut si aucune valeur fournie)}';

    protected $description = 'Configure les numéros de départ (demande, OS, fiches, certificats) pour reprendre la numérotation d\'un centre existant.';

    public function handle(): int
    {
        $year = (int) ($this->option('annee') ?: now()->format('Y'));
        if ($year < 2000 || $year > 2100) {
            $this->error('Année invalide.');

            return self::FAILURE;
        }

        if ($this->option('liste')) {
            $this->displayStatus($year);

            return self::SUCCESS;
        }

        $inputs = $this->collectInputs($year);
        if ($inputs === []) {
            $this->displayStatus($year);
            $this->newLine();
            $this->comment('Aucune valeur à appliquer. Utilisez --liste ou passez des options (--ordre-service=901, etc.).');

            return self::SUCCESS;
        }

        $forcer = (bool) $this->option('forcer');
        $this->newLine();
        $this->components->info("Application pour l'année {$year}".($forcer ? ' (mode --forcer)' : ''));

        $applied = [];

        if (array_key_exists('demande', $inputs)) {
            $applied['demande'] = $this->applyDemande($year, $inputs['demande'], $forcer);
        }

        foreach (DocumentNumeroSequenceService::managedDocumentTypes() as $type) {
            if (! array_key_exists($type, $inputs)) {
                continue;
            }
            $applied[$type] = $this->applyDocument($type, $year, $inputs[$type], DocumentNumeroSequenceService::BUCKET_GLOBAL, $forcer);
        }

        if ($this->option('enregistrer-config')) {
            $this->writeConfigFile($year, $applied);
        }

        $this->newLine();
        $this->components->info('État après configuration :');
        $this->displayStatus($year);

        return self::SUCCESS;
    }

    /**
     * @return array<string, int>
     */
    private function collectInputs(int $year): array
    {
        $map = [
            'demande' => $this->option('demande'),
            'ordre_service' => $this->option('ordre-service'),
            DocumentNumeroSequenceService::TYPE_RAPPORT_VERIFICATION => $this->option('rapport-verification'),
            DocumentNumeroSequenceService::TYPE_FICHE_INTERVENTION_VAI => $this->option('fiche-intervention-vai'),
            DocumentNumeroSequenceService::TYPE_FICHE_INTERVENTION_VP => $this->option('fiche-intervention-vp'),
            DocumentNumeroSequenceService::TYPE_CERTIFICAT_VP => $this->option('certificat-vp'),
            DocumentNumeroSequenceService::TYPE_CERTIFICAT_INSTALLATION => $this->option('certificat-installation'),
        ];

        $hasCli = false;
        $out = [];
        foreach ($map as $key => $raw) {
            if ($raw === null || $raw === '') {
                continue;
            }
            if (! is_numeric($raw)) {
                $this->error("Valeur non numérique pour {$key} : {$raw}");

                return [];
            }
            $out[$key] = max(0, (int) $raw);
            $hasCli = true;
        }

        $interactive = $this->option('interactif') || (! $hasCli && ! $this->option('liste'));
        if (! $interactive) {
            return $out;
        }

        if ($hasCli) {
            return $out;
        }

        $this->components->info("Configuration interactive — année {$year}");
        $this->line('Indiquez le DERNIER numéro déjà utilisé (laissez vide pour ne pas modifier).');
        $this->newLine();

        $labels = DocumentNumeroSequenceService::documentTypeLabels();
        $questions = array_merge(
            ['demande' => config('document_sequences.labels.demande', 'Numéro de demande')],
            $labels,
        );

        foreach ($questions as $key => $label) {
            $current = $this->currentLastNum($key, $year);
            $next = $current + 1;
            $answer = $this->ask("{$label} [actuel: {$current}, prochain: {$next}]");
            if ($answer === null || trim((string) $answer) === '') {
                continue;
            }
            if (! is_numeric($answer)) {
                $this->warn("  Ignoré (non numérique) : {$answer}");
                continue;
            }
            $out[$key] = max(0, (int) $answer);
        }

        return $out;
    }

    private function currentLastNum(string $key, int $year): int
    {
        if ($key === 'demande') {
            return DocumentNumeroSequenceService::lastAllocatedDemande($year);
        }

        return DocumentNumeroSequenceService::lastAllocated($key, $year, DocumentNumeroSequenceService::BUCKET_GLOBAL);
    }

    private function applyDemande(int $year, int $requested, bool $forcer): int
    {
        $dbMax = DocumentNumeroSequenceService::maxDemandeSequenceFromDb($year);
        $applied = $forcer ? $requested : max($requested, $dbMax);

        DocumentNumeroSequenceService::setLastNumDemande($year, $applied);

        $this->line(sprintf(
            '  Demande : dernier=%d → prochain=%04d/%d%s',
            $applied,
            $applied + 1,
            $year,
            $dbMax > $requested && ! $forcer ? " (relevé depuis la base : {$dbMax})" : '',
        ));

        return $applied;
    }

    private function applyDocument(string $type, int $year, int $requested, string $bucket, bool $forcer): int
    {
        $dbMax = DocumentNumeroSequenceService::maxFromExistingDemandes($type, $year, $bucket);
        $applied = $forcer ? $requested : max($requested, $dbMax);

        DocumentNumeroSequenceService::setLastNum($type, $year, $applied, $bucket);

        $label = DocumentNumeroSequenceService::documentTypeLabels()[$type] ?? $type;
        $preview = $this->formatPreview($type, $applied + 1, $year);

        $this->line(sprintf(
            '  %s : dernier=%d → prochain=%s%s',
            $label,
            $applied,
            $preview,
            $dbMax > $requested && ! $forcer ? " (relevé depuis la base : {$dbMax})" : '',
        ));

        return $applied;
    }

    private function formatPreview(string $type, int $next, int $year): string
    {
        return match ($type) {
            DocumentNumeroSequenceService::TYPE_ORDRE_SERVICE => sprintf('%04d/%d', $next, $year),
            DocumentNumeroSequenceService::TYPE_RAPPORT_VERIFICATION,
            DocumentNumeroSequenceService::TYPE_FICHE_INTERVENTION_VAI,
            DocumentNumeroSequenceService::TYPE_FICHE_INTERVENTION_VP => sprintf('RV- %04d /%d', $next, $year),
            DocumentNumeroSequenceService::TYPE_CERTIFICAT_VP,
            DocumentNumeroSequenceService::TYPE_CERTIFICAT_INSTALLATION => sprintf('CERT- %04d /%d', $next, $year),
            default => (string) $next,
        };
    }

    private function displayStatus(int $year): void
    {
        $this->newLine();
        $this->components->info("Numérotation — année {$year}");
        $this->line('  (dernier utilisé → prochain document)');
        $this->newLine();

        $demandeLast = DocumentNumeroSequenceService::lastAllocatedDemande($year);
        $demandeDb = DocumentNumeroSequenceService::maxDemandeSequenceFromDb($year);
        $this->table(
            ['Type', 'Dernier n°', 'Prochain n°', 'Max en base demandes'],
            [[
                config('document_sequences.labels.demande', 'Numéro de demande'),
                $demandeLast,
                sprintf('%04d/%d', $demandeLast + 1, $year),
                $demandeDb,
            ]],
        );

        $rows = [];
        foreach (DocumentNumeroSequenceService::managedDocumentTypes() as $type) {
            $last = DocumentNumeroSequenceService::lastAllocated($type, $year, DocumentNumeroSequenceService::BUCKET_GLOBAL);
            $dbMax = DocumentNumeroSequenceService::maxFromExistingDemandes($type, $year, DocumentNumeroSequenceService::BUCKET_GLOBAL);
            $rows[] = [
                DocumentNumeroSequenceService::documentTypeLabels()[$type] ?? $type,
                $last,
                $this->formatPreview($type, $last + 1, $year),
                $dbMax,
            ];
        }

        $this->table(['Type', 'Dernier n°', 'Prochain n°', 'Max en base demandes'], $rows);

        $configVals = config("document_sequences.initial_last_num.{$year}", []);
        if (is_array($configVals) && $configVals !== []) {
            $this->newLine();
            $this->comment('Valeurs dans config/document_sequences.php :');
            foreach ($configVals as $k => $v) {
                if (is_scalar($v)) {
                    $this->line("  {$k}: {$v}");
                }
            }
        }
    }

    /**
     * @param  array<string, int>  $applied
     */
    private function writeConfigFile(int $year, array $applied): void
    {
        $path = config_path('document_sequences.php');
        if (! File::exists($path)) {
            $this->warn('Fichier config introuvable, écriture ignorée.');

            return;
        }

        $config = require $path;
        if (! is_array($config)) {
            $this->warn('Config invalide, écriture ignorée.');

            return;
        }

        $config['initial_last_num'] ??= [];
        $config['initial_last_num'][$year] = array_merge(
            is_array($config['initial_last_num'][$year] ?? null) ? $config['initial_last_num'][$year] : [],
            $applied,
        );

        $export = var_export($config, true);
        $content = "<?php\n\n/**\n * Numéros de départ par année (dernier numéro déjà utilisé ; le prochain document = last_num + 1).\n * Configurer via : php artisan numeros:configurer\n */\nreturn {$export};\n";

        File::put($path, $content);
        $this->components->info("Config enregistrée : {$path}");
    }
}
