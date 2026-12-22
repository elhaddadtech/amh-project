<?php

namespace App\Services;

use App\Models\BackupRun;
use App\Models\BackupSetting;
use App\Models\User;
use App\Mail\BackupComplete;
use App\Support\SuperAdminIdentity;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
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
        $this->applySettings($setting);
        $this->fallbackBackup->resolveArchivePassword($setting);

        $targetDisks = $setting->targetDisks();
        $driveWarning = null;
        if ($setting->drive_enabled && ! $setting->hasDriveCredentials()) {
            $targetDisks = array_filter($targetDisks, fn (string $d) => $d !== 'google');
            config(['backup.backup.destination.disks' => array_values($targetDisks)]);
            config(['backup.monitor_backups.0.disks' => array_values($targetDisks)]);
            $driveWarning = 'Google Drive configuration incomplete.';
        }

        $startedAt = now();
        $filename = $this->buildFilename($setting, $startedAt);
        $run = BackupRun::query()->create([
            'backup_setting_id' => $setting->id,
            'requested_by' => $user?->id,
            'trigger' => $trigger,
            'status' => 'running',
            'target_disks' => $targetDisks,
            'filename' => $filename,
            'started_at' => $startedAt,
            'metadata' => [
                'engine' => 'spatie',
                'local_path' => $setting->resolvedLocalPath(),
                'drive_warning' => $driveWarning,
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
            $uploadedPath = null;
            $driveMessage = null;

            if ($latest && $setting->drive_enabled && $setting->hasDriveCredentials()) {
                try {
                    $uploadedPath = $this->uploadFallbackToDrive($latest['path'], $latest['name']);
                } catch (Throwable $driveException) {
                    $driveMessage = 'Upload Drive: '.$driveException->getMessage();
                }
            }

            $this->markRunFinished(
                $run,
                'success',
                $driveMessage ? "Backup termine avec Spatie. {$driveMessage}" : 'Backup termine avec Spatie.',
                $output,
                [
                    'engine' => 'spatie',
                    'exit_code' => $exitCode,
                    'local_path' => $latest['path'] ?? null,
                    'drive_path' => $uploadedPath,
                    'drive_error' => $driveMessage,
                ],
                $uploadedPath ?: ($latest['name'] ?? $filename),
                $latest['size'] ?? null,
            );
        } catch (Throwable $spatieException) {
            $this->runWithFallback($run, $setting, $spatieException, $filename);
        }

        $run->load('requester');
        if ($run->status === 'success') {
            BackupRun::pruneToLatestSuccessful(BackupRun::RETENTION_PAR_MOIS);
        }
        $this->notifyFailure($setting, $run);

        return $run->toApiPayload();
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

        $archivePassword = trim((string) ($setting->archive_password ?: config('backup.archive_password', '')));

        config([
            'filesystems.disks.backup_local.root' => $setting->resolvedLocalPath(),
            'backup.destination_path' => $setting->resolvedLocalPath(),
            'backup.archive_password' => $archivePassword,
            'backup.backup.password' => $archivePassword !== '' ? $archivePassword : null,
            'backup.backup.encryption' => $archivePassword !== '' ? 'aes256' : 'none',
            'backup.prefix' => $this->cleanPrefix($setting),
            'backup.retention_days' => $setting->retention_days,
            'backup.auto_enabled' => $setting->enabled,
            'backup.auto_time' => $setting->daily_time ?: '02:00',
            'backup.auto_frequency' => $setting->schedule_frequency ?? 'daily',
            'backup.auto_cron' => $setting->schedule_cron,
            'backup.include_paths' => $includeMap,
            'backup.backup.name' => (string) config('app.name', 'AMH'),
            'backup.backup.source.files.include' => $includePaths,
            'backup.backup.destination.filename_prefix' => $this->cleanPrefix($setting).'-',
            'backup.backup.destination.disks' => ['backup_local'],
            'backup.notifications.mail.to' => SuperAdminIdentity::notificationEmail($setting->notification_email)
                ?? (SuperAdminIdentity::email() ?? SuperAdminIdentity::localEmail()),
            'backup.monitor_backups.0.name' => (string) config('app.name', 'AMH'),
            'backup.monitor_backups.0.disks' => ['backup_local'],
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
            $driveMessage = null;

            if ($setting->drive_enabled && $setting->hasDriveCredentials()) {
                try {
                    $uploadedPath = $this->uploadFallbackToDrive($zipPath, $zipName);
                } catch (Throwable $driveException) {
                    $driveMessage = 'Upload Drive: '.$driveException->getMessage();
                }
            }

            if (! $setting->local_enabled && is_file($zipPath)) {
                @unlink($zipPath);
            }

            $this->markRunFinished(
                $run,
                $driveMessage ? 'success' : 'success',
                $driveMessage ? "Backup termine avec le moteur AMH. {$driveMessage}" : 'Backup termine avec le moteur AMH apres echec Spatie.',
                "Erreur Spatie:\n".$spatieException->getMessage(),
                [
                    'engine' => 'system-fallback',
                    'requested_filename' => $filename,
                    'spatie_error' => Str::limit($spatieException->getMessage(), 1500, '...'),
                    'drive_path' => $uploadedPath,
                    'drive_error' => $driveMessage,
                    'manifest' => $result['manifest'] ?? null,
                ],
                $uploadedPath ?: $zipName,
                $size,
            );
        } catch (Throwable $fallbackException) {
            $this->markRunFinished(
                $run,
                'failed',
                $fallbackException->getMessage(),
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

    /**
     * Notifie par email UNIQUEMENT les échecs de sauvegarde.
     *
     * Un succès reste silencieux (aucun email envoyé) ; un échec déclenche un
     * email « intervention requise » vers notification_email afin que la
     * sauvegarde puisse être relancée manuellement. Best-effort : jamais
     * bloquant, même si l'envoi échoue.
     */
    public function notifyFailure(BackupSetting $setting, BackupRun $run): void
    {
        if ($run->status !== 'failed') {
            return; // succès (y compris via moteur AMH/fallback) : aucun email
        }

        $email = SuperAdminIdentity::notificationEmail($setting->notification_email);
        if (! $email) {
            return;
        }

        try {
            Mail::to($email)->send(new BackupComplete($run));
        } catch (Throwable) {
            // notification email is best-effort only
        }
    }
}
