<?php

namespace App\Console\Commands;

use App\Models\BackupRun;
use App\Services\SystemBackupService;
use Illuminate\Console\Command;

class SystemBackupCommand extends Command
{
    protected $signature = 'backup:system
                            {--chemin= : Dossier de destination du fichier .zip (sinon BACKUP_PATH / config)}
                            {--liste : Lister les sauvegardes existantes sans en créer}
                            {--sans-rotation : Ne pas supprimer les anciennes sauvegardes}';

    protected $description = 'Sauvegarde automatique : base de données + photos + signatures (+ fichiers privés) en .zip';

    public function handle(SystemBackupService $service): int
    {
        $destination = $this->option('chemin');

        if ($this->option('liste')) {
            $this->displayBackupList($service, $destination);

            return self::SUCCESS;
        }

        $destLabel = $destination ?: (string) config('backup.destination_path');
        $this->components->info('Démarrage de la sauvegarde AMH');
        $this->line('Destination : '.$destLabel);
        $this->newLine();

        try {
            $result = $service->run(
                is_string($destination) && $destination !== '' ? $destination : null,
                ! $this->option('sans-rotation'),
            );
        } catch (\Throwable $e) {
            $this->error('Échec : '.$e->getMessage());

            return self::FAILURE;
        }

        $this->components->info('Sauvegarde terminée');
        $this->line('Fichier : '.$result['zip_path']);
        $this->line('Taille  : '.SystemBackupService::formatBytes($result['zip_size']));
        $this->newLine();
        $this->comment('Contenu :');
        $this->line('  - Base de données ('.$result['manifest']['database_file'].')');
        foreach ($result['manifest']['included_directories'] as $dir) {
            $this->line('  - Fichiers/'.$dir);
        }

        return self::SUCCESS;
    }

    private function displayBackupList(SystemBackupService $service, mixed $destination): void
    {
        $destLabel = is_string($destination) && $destination !== ''
            ? $destination
            : (string) config('backup.destination_path');

        $this->components->info('Sauvegardes dans : '.$destLabel);
        $items = $service->listBackups(is_string($destination) && $destination !== '' ? $destination : null);

        if ($items === []) {
            $this->warn('Aucune sauvegarde trouvée.');

            return;
        }

        $rows = array_map(fn (array $item) => [
            basename($item['path']),
            SystemBackupService::formatBytes($item['size']),
            $item['modified_at'],
            $item['path'],
        ], $items);

        $this->table(['Archive', 'Taille', 'Date', 'Chemin complet'], $rows);

        $this->newLine();
        $this->comment('Rotation mensuelle : conservation des '
            . BackupRun::RETENTION_PAR_MOIS . ' dernières archives du mois courant ;'
            . ' les archives des mois précédents ne sont jamais écrasées.');
    }
}
