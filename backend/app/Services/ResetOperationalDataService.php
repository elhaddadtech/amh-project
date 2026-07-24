<?php

namespace App\Services;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Remet à zéro les données opérationnelles (demandes, clients, véhicules, interventions…)
 * tout en conservant la configuration système (utilisateurs, questions, matériels, chrono ref.).
 */
class ResetOperationalDataService
{
    /**
     * Tables vidées (enfants avant parents ; contraintes FK désactivées pendant l'opération).
     *
     * @var list<string>
     */
    public const TABLES_TO_TRUNCATE = [
        'conversation_messages',
        'conversation_participants',
        'conversations',
        'reponses_questions',
        'photos_vehicule',
        'conditions_prealables',
        'plombages_controle',
        'controle_disque',
        'essais_metrologiques',
        'test_1000m',
        'rejets_demande',
        'validations',
        'photos_documents',
        'demande_messages',
        'messages',
        'interventions',
        'historique_demandes',
        'workflow_affectations',
        'demandes',
        'chronotachygraphes',
        'vehicules',
        'clients',
        'demande_numero_sequences',
        'document_numero_sequences',
    ];

    /**
     * @return array{tables: array<string, int>, sequences: array<string, mixed>, files: array<string, int|string>}
     */
    public function run(bool $cleanFiles = true, bool $clearCaches = true): array
    {
        $tableCounts = $this->truncateOperationalTables();
        $sequenceInfo = $this->resetNumeroSequences();
        $fileStats = $cleanFiles ? $this->cleanStorageFiles() : [];

        if ($clearCaches) {
            $this->clearApplicationCaches();
        }

        return [
            'tables' => $tableCounts,
            'sequences' => $sequenceInfo,
            'files' => $fileStats,
        ];
    }

    /**
     * @return array<string, int>
     */
    public function truncateOperationalTables(): array
    {
        $counts = [];

        foreach (self::TABLES_TO_TRUNCATE as $table) {
            if (! Schema::hasTable($table)) {
                continue;
            }
            $counts[$table] = (int) DB::table($table)->count();
        }

        Schema::disableForeignKeyConstraints();

        try {
            foreach (self::TABLES_TO_TRUNCATE as $table) {
                if (! Schema::hasTable($table)) {
                    continue;
                }
                DB::table($table)->truncate();
            }
        } finally {
            Schema::enableForeignKeyConstraints();
        }

        return $counts;
    }

    /**
     * @return array<string, mixed>
     */
    public function resetNumeroSequences(): array
    {
        $applied = [
            'demande_numero_sequences' => [],
            'document_numero_sequences' => [],
        ];

        $initial = config('document_sequences.initial_last_num', []);
        if (! is_array($initial)) {
            return $applied;
        }

        $now = now();

        foreach ($initial as $year => $types) {
            if (! is_numeric($year) || ! is_array($types)) {
                continue;
            }
            $year = (int) $year;

            if (Schema::hasTable('demande_numero_sequences') && array_key_exists('demande', $types)) {
                DB::table('demande_numero_sequences')->insert([
                    'annee' => $year,
                    'last_num' => max(0, (int) $types['demande']),
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                $applied['demande_numero_sequences'][$year] = (int) $types['demande'];
            }

            if (! Schema::hasTable('document_numero_sequences')) {
                continue;
            }

            foreach (DocumentNumeroSequenceService::managedDocumentTypes() as $documentType) {
                if (! array_key_exists($documentType, $types)) {
                    continue;
                }

                DB::table('document_numero_sequences')->insert([
                    'document_type' => $documentType,
                    'annee' => $year,
                    'prestation_bucket' => DocumentNumeroSequenceService::BUCKET_GLOBAL,
                    'last_num' => max(0, (int) $types[$documentType]),
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                $applied['document_numero_sequences']["{$documentType}/{$year}/_"] = (int) $types[$documentType];
            }
        }

        return $applied;
    }

    /**
     * @return array<string, int|string>
     */
    public function cleanStorageFiles(): array
    {
        $stats = [];

        $publicDisk = Storage::disk('public');

        $publicPaths = [
            'photos/documents' => 'photos/documents',
            'photos/vehicule' => 'photos/vehicule',
            'signatures/validations' => 'signatures/validations',
        ];

        foreach ($publicPaths as $label => $path) {
            if ($publicDisk->exists($path)) {
                $stats[$label] = $this->countFilesRecursive($publicDisk->allFiles($path));
                $publicDisk->deleteDirectory($path);
            } else {
                $stats[$label] = 0;
            }
        }

        $privateReports = storage_path('app/private/intervention-reports');
        if (is_dir($privateReports)) {
            $stats['intervention-reports'] = $this->countFilesInDirectory($privateReports);
            File::deleteDirectory($privateReports);
        } else {
            $stats['intervention-reports'] = 0;
        }

        return $stats;
    }

    public function clearApplicationCaches(): void
    {
        Artisan::call('cache:clear');
        Artisan::call('config:clear');
        Artisan::call('route:clear');
        Artisan::call('view:clear');
    }

    /**
     * @param  list<string>  $files
     */
    private function countFilesRecursive(array $files): int
    {
        return count($files);
    }

    private function countFilesInDirectory(string $directory): int
    {
        if (! is_dir($directory)) {
            return 0;
        }

        $count = 0;
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS),
        );

        foreach ($iterator as $item) {
            if ($item->isFile()) {
                $count++;
            }
        }

        return $count;
    }
}
