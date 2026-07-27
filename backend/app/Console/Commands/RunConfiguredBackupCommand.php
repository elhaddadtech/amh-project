<?php

namespace App\Console\Commands;

use App\Models\BackupSetting;
use App\Services\ConfiguredBackupService;
use Illuminate\Console\Command;

class RunConfiguredBackupCommand extends Command
{
    protected $signature = 'backup:configured {--trigger=auto : Origine de l execution (auto/manual)}';

    protected $description = 'Run AMH configured backup with database, sensitive storage and optional Google Drive upload.';

    public function handle(ConfiguredBackupService $service): int
    {
        $setting = BackupSetting::current();
        $trigger = (string) $this->option('trigger');

        if ($trigger === 'auto' && ! $setting->enabled) {
            $this->info('Backup automatique desactive.');

            return self::SUCCESS;
        }

        try {
            $result = $service->run($setting, null, $trigger);
        } catch (\Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->line((string) ($result['message'] ?? 'Backup termine.'));
        $this->line('Statut : '.($result['status'] ?? 'inconnu'));
        $this->line('Fichier : '.($result['filename'] ?? 'n/a'));

        return ($result['status'] ?? null) === 'failed' ? self::FAILURE : self::SUCCESS;
    }
}
