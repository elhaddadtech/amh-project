<?php

namespace App\Jobs;

use App\Models\BackupRun;
use App\Models\BackupSetting;
use App\Services\ConfiguredBackupService;
use App\Services\SystemBackupService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class BackupDatabaseJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 120;
    public int $tries = 1;

    public function __construct(public ?string $numeroOds = null) {}

    public function handle(SystemBackupService $service, ConfiguredBackupService $configured): void
    {
        $startedAt = now();
        $setting = null;
        try {
            $setting = BackupSetting::current();
        } catch (\Throwable) {
            $setting = null;
        }

        $run = BackupRun::query()->create([
            'backup_setting_id' => $setting?->id,
            'trigger' => 'auto_db',
            'status' => 'running',
            'target_disks' => ['local_db'],
            'started_at' => $startedAt,
            'message' => 'Sauvegarde automatique de la base en cours.',
            'metadata' => [
                'engine' => 'db_only',
                'numero_ods' => $this->numeroOds,
            ],
        ]);

        try {
            $result = $service->runDatabaseOnly(null, $this->numeroOds);
            $finishedAt = now();
            $run->fill([
                'status' => 'success',
                'filename' => $result['filename'],
                'size_bytes' => $result['size'],
                'finished_at' => $finishedAt,
                'duration_seconds' => max(0, $startedAt->diffInSeconds($finishedAt)),
                'message' => 'Sauvegarde automatique de la base terminée.',
                'metadata' => array_merge($run->metadata ?? [], [
                    'engine' => 'db_only',
                    'local_path' => $result['path'],
                    'numero_ods' => $this->numeroOds,
                ]),
            ])->save();
        } catch (\Throwable $e) {
            $finishedAt = now();
            $run->fill([
                'status' => 'failed',
                'finished_at' => $finishedAt,
                'duration_seconds' => max(0, $startedAt->diffInSeconds($finishedAt)),
                'message' => Str::limit($e->getMessage(), 500, '...'),
                'metadata' => array_merge($run->metadata ?? [], [
                    'engine' => 'db_only',
                    'error' => Str::limit($e->getMessage(), 1500, '...'),
                    'numero_ods' => $this->numeroOds,
                ]),
            ])->save();

            Log::warning('Backup DB auto échoué: '.$e->getMessage());

            try {
                if ($setting !== null) {
                    $configured->notifyFailure($setting, $run);
                }
            } catch (\Throwable) {
                // notification best-effort
            }
        }
    }
}
