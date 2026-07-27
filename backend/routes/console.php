<?php

use App\Models\User;
use App\Models\BackupSetting;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Storage;

$configuredBackupTime = (string) config('backup.auto_time', '02:00');
try {
    $configuredBackupTime = (string) (BackupSetting::query()->value('daily_time') ?: $configuredBackupTime);
} catch (\Throwable) {
    // Table backup_settings can be absent before the first migration.
}

Schedule::command('backup:configured --trigger=auto')
    ->dailyAt($configuredBackupTime)
    ->when(function () {
        try {
            return BackupSetting::current()->enabled;
        } catch (\Throwable) {
            return (bool) config('backup.auto_enabled', false);
        }
    })
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/backup.log'));

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('signatures:migrate-user-paths {--dry-run : Preview changes without writing} {--to-id : Move flat paths to signatures/users/{id}/}', function () {
    $disk = Storage::disk('public');
    $dryRun = (bool) $this->option('dry-run');
    $toId = (bool) $this->option('to-id');

    $rows = User::query()
        ->whereNotNull('signature_image_path')
        ->get(['id', 'signature_image_path']);

    $migrated = 0;
    $skipped = 0;
    $missing = 0;
    $errors = 0;
    $dirsToCleanup = [];

    foreach ($rows as $user) {
        $oldPath = trim(str_replace('\\', '/', (string) $user->signature_image_path), '/');
        if ($oldPath === '' || ! str_starts_with($oldPath, 'signatures/users/')) {
            $skipped++;
            continue;
        }

        $parts = explode('/', $oldPath);
        $isLegacyWithUserId = count($parts) >= 4 && ctype_digit((string) ($parts[2] ?? ''));
        $isFlat = count($parts) === 3;

        if ($toId) {
            if (! $isFlat) {
                $skipped++;
                continue;
            }
            $newPath = 'signatures/users/'.$user->id.'/'.basename($oldPath);
        } else {
            if (! $isLegacyWithUserId) {
                $skipped++;
                continue;
            }
            $newPath = 'signatures/users/'.basename($oldPath);
        }

        if ($newPath === $oldPath) {
            $skipped++;
            continue;
        }

        $oldExists = $disk->exists($oldPath);
        $newExists = $disk->exists($newPath);
        if (! $oldExists && ! $newExists) {
            $this->warn("Missing source for user #{$user->id}: {$oldPath}");
            $missing++;
            continue;
        }

        $this->line("User #{$user->id}: {$oldPath} -> {$newPath}".($dryRun ? ' [dry-run]' : ''));

        if ($dryRun) {
            $migrated++;
            continue;
        }

        try {
            if (! $newExists && $oldExists) {
                $copied = $disk->copy($oldPath, $newPath);
                if (! $copied) {
                    throw new \RuntimeException("Unable to copy {$oldPath} to {$newPath}");
                }
            }

            $user->signature_image_path = $newPath;
            $user->save();

            if ($oldExists && $oldPath !== $newPath) {
                $disk->delete($oldPath);
                $dirsToCleanup[] = dirname($oldPath);
            }

            $migrated++;
        } catch (\Throwable $e) {
            $errors++;
            $this->error("Failed for user #{$user->id}: ".$e->getMessage());
        }
    }

    if (! $dryRun) {
        foreach (array_unique($dirsToCleanup) as $dir) {
            $dir = trim(str_replace('\\', '/', (string) $dir), '/');
            if (! str_starts_with($dir, 'signatures/users/')) {
                continue;
            }
            if ($dir === 'signatures/users') {
                continue;
            }
            if ($disk->exists($dir) && $disk->files($dir) === [] && $disk->directories($dir) === []) {
                $disk->deleteDirectory($dir);
            }
        }
    }

    $this->newLine();
    $this->info('User signature migration summary:');
    $this->line("Migrated: {$migrated}");
    $this->line("Skipped: {$skipped}");
    $this->line("Missing: {$missing}");
    $this->line("Errors: {$errors}");
})->purpose('Migrate user signature paths between flat and per-user-id folders.');
