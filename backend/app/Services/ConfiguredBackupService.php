<?php

namespace App\Services;

use App\Models\BackupRun;
use App\Models\BackupSetting;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class ConfiguredBackupService
{
    public function __construct(private readonly SystemBackupService $fallbackBackup)
    {
    }

    /**
     * @return array<string, mixed>
     */
    public function run(BackupSetting $setting, ?User $user = null, string $trigger = 'manual'): array
    {
        $this->guardDriveConfiguration($setting);
        $this->applySettings($setting);

        $startedAt = now();
        $filename = $this->buildFilename($setting, $startedAt);
        $run = BackupRun::query()->create([
            'backup_setting_id' => $setting->id,
            'requested_by' => $user?->id,
            'trigger' => $trigger,
            'status' => 'running',
            'target_disks' => $setting->targetDisks(),
            'filename' => $filename,
            'started_at' => $startedAt,
            'metadata' => [
                'engine' => 'spatie',
                'local_path' => $setting->resolvedLocalPath(),
            ],
        ]);

        try {
            $exitCode = Artisan::call('backup:run', [
                '--filename' => $filename,
                '--disable-notifications' => true,
                '--timeout' => 900,
            ]);

            $output = Artisan::output();
            if ($exitCode !== 0) {
                throw new \RuntimeException("Spatie backup:run a echoue avec le code {$exitCode}.\n".$output);
            }

            $latest = $this->findLocalZip($setting->resolvedLocalPath(), $filename);
            $this->markRunFinished(
                $run,
                'success',
                'Backup termine avec Spatie.',
                $output,
                [
                    'engine' => 'spatie',
                    'exit_code' => $exitCode,
                    'local_path' => $latest['path'] ?? null,
                ],
                $latest['name'] ?? $filename,
                $latest['size'] ?? null,
            );
        } catch (Throwable $spatieException) {
            $this->runWithFallback($run, $setting, $spatieException, $filename);
        }

        return $run->fresh(['requester'])->toApiPayload();
    }

    public function testDrive(BackupSetting $setting): void
    {
        if (! $setting->drive_enabled) {
            throw new \RuntimeException('Activez Google Drive avant de tester la connexion.');
        }
        if (! $setting->hasDriveCredentials()) {
            throw new \RuntimeException('Configuration Google Drive incomplete.');
        }

        $this->applySettings($setting);
        $path = 'amh-backup-healthcheck.txt';
        Storage::disk('google')->put($path, 'AMH backup healthcheck '.now()->toIso8601String());
        Storage::disk('google')->delete($path);
    }

    public function applySettings(BackupSetting $setting): void
    {
        if (in_array('backup_local', $setting->targetDisks(), true)) {
            File::ensureDirectoryExists($setting->resolvedLocalPath());
        }
        File::ensureDirectoryExists(storage_path('app/backup-temp'));

        $includePaths = $setting->includePaths();
        if ($includePaths === []) {
            $includePaths = array_values(array_filter([
                is_dir(storage_path('app/public')) ? storage_path('app/public') : null,
                is_dir(storage_path('app/private')) ? storage_path('app/private') : null,
            ]));
        }

        $includeMap = [];
        if ($setting->include_public_storage && is_dir(storage_path('app/public'))) {
            $includeMap['public_storage'] = storage_path('app/public');
        }
        if ($setting->include_private_storage && is_dir(storage_path('app/private'))) {
            $includeMap['private_storage'] = storage_path('app/private');
        }
        if ($setting->include_public_symlink && is_dir(public_path('storage'))) {
            $includeMap['public_symlink'] = public_path('storage');
        }

        config([
            'filesystems.disks.backup_local.root' => $setting->resolvedLocalPath(),
            'backup.destination_path' => $setting->resolvedLocalPath(),
            'backup.prefix' => $this->cleanPrefix($setting),
            'backup.retention_days' => $setting->retention_days,
            'backup.auto_enabled' => $setting->enabled,
            'backup.auto_time' => $setting->daily_time ?: '02:00',
            'backup.include_paths' => $includeMap,
            'backup.backup.name' => (string) config('app.name', 'AMH'),
            'backup.backup.source.files.include' => $includePaths,
            'backup.backup.destination.filename_prefix' => $this->cleanPrefix($setting).'-',
            'backup.backup.destination.disks' => $setting->targetDisks(),
            'backup.notifications.mail.to' => $setting->notification_email ?: 'a.elhaddad@uca.ac.ma',
            'backup.monitor_backups.0.name' => (string) config('app.name', 'AMH'),
            'backup.monitor_backups.0.disks' => $setting->targetDisks(),
            'backup.cleanup.default_strategy.keep_daily_backups_for_days' => $setting->retention_days,
        ]);

        if ($setting->drive_enabled && $setting->hasDriveCredentials()) {
            config(['filesystems.disks.google' => $setting->googleDiskConfig()]);
        }

        foreach (['backup_local', 'google'] as $disk) {
            try {
                Storage::forgetDisk($disk);
            } catch (Throwable) {
                // Disk cache is best-effort only.
            }
        }
    }

    private function runWithFallback(
        BackupRun $run,
        BackupSetting $setting,
        Throwable $spatieException,
        string $filename,
    ): void {
        $fallbackDestination = $setting->local_enabled
            ? $setting->resolvedLocalPath()
            : storage_path('app/backup-temp/configured-backups');

        try {
            $result = $this->fallbackBackup->run($fallbackDestination, true);
            $zipPath = (string) $result['zip_path'];
            $zipName = basename($zipPath);
            $size = (int) ($result['zip_size'] ?? @filesize($zipPath) ?: 0);
            $uploadedPath = null;

            if ($setting->drive_enabled && $setting->hasDriveCredentials()) {
                $uploadedPath = $this->uploadFallbackToDrive($zipPath, $zipName);
            }

            if (! $setting->local_enabled && is_file($zipPath)) {
                @unlink($zipPath);
            }

            $this->markRunFinished(
                $run,
                'success',
                'Backup termine avec le moteur AMH apres echec Spatie.',
                "Erreur Spatie:\n".$spatieException->getMessage(),
                [
                    'engine' => 'system-fallback',
                    'requested_filename' => $filename,
                    'spatie_error' => Str::limit($spatieException->getMessage(), 1500, '...'),
                    'drive_path' => $uploadedPath,
                    'manifest' => $result['manifest'] ?? null,
                ],
                $uploadedPath ?: $zipName,
                $size,
            );
        } catch (Throwable $fallbackException) {
            $message = $this->friendlyGoogleDriveMessage($fallbackException) ?: $fallbackException->getMessage();
            $this->markRunFinished(
                $run,
                'failed',
                $message,
                "Erreur Spatie:\n".$spatieException->getMessage()."\n\nErreur fallback:\n".$fallbackException->getMessage(),
                [
                    'engine' => 'failed',
                    'requested_filename' => $filename,
                    'spatie_error' => Str::limit($spatieException->getMessage(), 1500, '...'),
                    'fallback_error' => Str::limit($fallbackException->getMessage(), 1500, '...'),
                ],
                $filename,
                null,
            );
        }
    }

    private function uploadFallbackToDrive(string $zipPath, string $zipName): string
    {
        if (! is_file($zipPath)) {
            throw new \RuntimeException("Archive introuvable pour upload Drive : {$zipPath}");
        }

        $remotePath = trim((string) config('backup.backup.name', 'AMH'), '/').'/'.$zipName;
        $stream = fopen($zipPath, 'rb');
        if ($stream === false) {
            throw new \RuntimeException("Impossible de lire l'archive : {$zipPath}");
        }

        try {
            Storage::disk('google')->put($remotePath, $stream);
        } finally {
            fclose($stream);
        }

        return $remotePath;
    }

    private function markRunFinished(
        BackupRun $run,
        string $status,
        string $message,
        ?string $output,
        array $metadata,
        ?string $filename,
        ?int $size,
    ): void {
        $finishedAt = now();
        $run->forceFill([
            'status' => $status,
            'message' => $message,
            'output' => $output,
            'filename' => $filename,
            'size_bytes' => $size,
            'finished_at' => $finishedAt,
            'duration_seconds' => $run->started_at ? (int) $run->started_at->diffInSeconds($finishedAt) : null,
            'metadata' => array_filter($metadata, fn ($value) => $value !== null),
        ])->save();
    }

    private function buildFilename(BackupSetting $setting, mixed $startedAt): string
    {
        return $this->cleanPrefix($setting).'-'.$startedAt->format('Y-m-d-H-i-s').'.zip';
    }

    private function cleanPrefix(BackupSetting $setting): string
    {
        $prefix = trim((string) ($setting->filename_prefix ?: 'amh-backup'));
        $prefix = preg_replace('/[^A-Za-z0-9._-]+/', '-', $prefix) ?: 'amh-backup';

        return trim($prefix, '-_.') ?: 'amh-backup';
    }

    /**
     * @return array{name: string, path: string, size: int}|null
     */
    private function findLocalZip(string $root, string $filename): ?array
    {
        if (! is_dir($root)) {
            return null;
        }

        $needle = '-'.$filename;
        $latest = null;
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS),
        );

        foreach ($iterator as $item) {
            /** @var \SplFileInfo $item */
            if (! $item->isFile() || strtolower($item->getExtension()) !== 'zip') {
                continue;
            }

            $path = $item->getPathname();
            $basename = $item->getFilename();
            if ($basename !== $filename && ! str_ends_with($basename, $needle)) {
                continue;
            }

            if ($latest === null || $item->getMTime() > $latest['mtime']) {
                $relative = ltrim(str_replace(['/', '\\'], '/', Str::after($path, rtrim($root, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR)), '/');
                $latest = [
                    'name' => $relative ?: $basename,
                    'path' => $path,
                    'size' => (int) $item->getSize(),
                    'mtime' => $item->getMTime(),
                ];
            }
        }

        if ($latest === null) {
            return null;
        }

        unset($latest['mtime']);

        return $latest;
    }

    private function guardDriveConfiguration(BackupSetting $setting): void
    {
        if (! $setting->local_enabled && ! $setting->drive_enabled) {
            throw new \RuntimeException('Activez au moins la copie locale ou Google Drive.');
        }
        if ($setting->drive_enabled && $setting->serviceAccountTargetsMyDriveRoot()) {
            throw new \RuntimeException(
                "Google Drive service account ne peut pas ecrire dans My Drive/root car il n'a pas de quota. "
                .'Mettez un ID de dossier appartenant a un Shared Drive ou utilisez OAuth.',
            );
        }
        if ($setting->drive_enabled && ! $setting->hasDriveCredentials()) {
            throw new \RuntimeException('Google Drive est active, mais la configuration Drive est incomplete.');
        }
    }

    private function friendlyGoogleDriveMessage(Throwable $exception): ?string
    {
        $message = $exception->getMessage();
        if (str_contains($message, 'Service Accounts do not have storage quota')
            || str_contains($message, 'storageQuotaExceeded')
        ) {
            return "Google Drive refuse l'upload: un service account n'a pas de quota dans My Drive. "
                .'Utilisez un dossier dans un Shared Drive avec le service account comme membre, ou passez en OAuth.';
        }

        return null;
    }
}
