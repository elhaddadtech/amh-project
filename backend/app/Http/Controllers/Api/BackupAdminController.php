<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BackupRun;
use App\Models\BackupSetting;
use App\Services\ConfiguredBackupService;
use App\Services\SystemBackupService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class BackupAdminController extends Controller
{
    private const OWNER_EMAIL = 'a.elhaddad@uca.ac.ma';

    public function show(Request $request): JsonResponse
    {
        $this->authorizeOwner($request);

        return response()->json([
            'data' => $this->settingPayload($request),
            'runs' => $this->latestRuns(),
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $this->authorizeOwner($request);

        $validated = $request->validate([
            'enabled' => ['sometimes', 'boolean'],
            'daily_time' => ['nullable', 'date_format:H:i'],
            'schedule_frequency' => ['required', Rule::in(['daily', 'hourly', 'every_2_hours', 'every_3_hours', 'every_6_hours', 'every_12_hours', 'cron'])],
            'schedule_cron' => ['nullable', 'string', 'max:100'],
            'retention_days' => ['required', 'integer', 'min:1', 'max:365'],
            'filename_prefix' => ['required', 'string', 'max:80', 'regex:/^[A-Za-z0-9._-]+$/'],
            'local_path' => ['nullable', 'string', 'max:500'],
            'local_enabled' => ['sometimes', 'boolean'],
            'drive_enabled' => ['sometimes', 'boolean'],
            'google_client_id' => ['nullable', 'string', 'max:2000'],
            'google_client_secret' => ['nullable', 'string', 'max:2000'],
            'google_refresh_token' => ['nullable', 'string', 'max:2000'],
            'notification_email' => ['nullable', 'email', 'max:255'],
            'include_public_storage' => ['sometimes', 'boolean'],
            'include_private_storage' => ['sometimes', 'boolean'],
            'include_public_symlink' => ['sometimes', 'boolean'],
        ]);

        $setting = BackupSetting::current();
        $payload = [
            'enabled' => $request->boolean('enabled'),
            'daily_time' => $validated['daily_time'] ?? '02:00',
            'schedule_frequency' => $validated['schedule_frequency'],
            'schedule_cron' => $this->emptyToNull($validated['schedule_cron'] ?? null),
            'retention_days' => (int) $validated['retention_days'],
            'filename_prefix' => trim((string) $validated['filename_prefix']),
            'local_path' => $this->emptyToNull($validated['local_path'] ?? null),
            'local_enabled' => $request->boolean('local_enabled'),
            'drive_enabled' => $request->boolean('drive_enabled'),
            'notification_email' => $this->emptyToNull($validated['notification_email'] ?? null),
            'include_public_storage' => $request->boolean('include_public_storage'),
            'include_private_storage' => $request->boolean('include_private_storage'),
            'include_public_symlink' => $request->boolean('include_public_symlink'),
        ];

        foreach (['google_client_id', 'google_client_secret', 'google_refresh_token'] as $key) {
            if ($request->filled($key)) {
                $payload[$key] = (string) $validated[$key];
            }
        }

        $setting->fill($payload)->save();

        app(ConfiguredBackupService::class)->applySettings($setting->fresh());

        return response()->json([
            'message' => 'Configuration backup enregistree.',
            'data' => $this->settingPayload($request, $setting->fresh()),
            'runs' => $this->latestRuns(),
        ]);
    }

    public function clearKey(Request $request): JsonResponse
    {
        $this->authorizeOwner($request);

        $field = trim((string) $request->input('key'));
        $allowed = ['google_client_id', 'google_client_secret', 'google_refresh_token'];
        if (! in_array($field, $allowed, true)) {
            return response()->json(['message' => 'Champ non autorise.'], 422);
        }

        $setting = BackupSetting::current();
        $setting->forceFill([$field => null])->save();

        return response()->json([
            'message' => 'Champ efface.',
            'data' => $this->settingPayload($request, $setting->fresh()),
            'runs' => $this->latestRuns(),
        ]);
    }

    public function runs(Request $request): JsonResponse
    {
        $this->authorizeOwner($request);

        return response()->json(['data' => $this->latestRuns(50)]);
    }

    public function downloadRun(Request $request, BackupRun $backupRun): StreamedResponse|JsonResponse
    {
        $this->authorizeOwner($request);

        $path = $this->resolveBackupFilePath($backupRun);
        if ($path === null || ! is_file($path)) {
            return response()->json(['message' => 'Fichier backup introuvable sur le disque.'], 404);
        }

        return response()->streamDownload(function () use ($path) {
            readfile($path);
        }, basename($path), [
            'Content-Type' => 'application/zip',
            'Content-Length' => filesize($path),
        ]);
    }

    public function destroyRun(Request $request, BackupRun $backupRun): JsonResponse
    {
        $this->authorizeOwner($request);

        $path = $this->resolveBackupFilePath($backupRun);
        if ($path !== null && is_file($path)) {
            @unlink($path);
        }

        $backupRun->delete();

        return response()->json([
            'message' => 'Backup supprime.',
            'runs' => $this->latestRuns(),
        ]);
    }

    public function runManual(Request $request, ConfiguredBackupService $service): JsonResponse
    {
        $this->authorizeOwner($request);

        try {
            $result = $service->run(BackupSetting::current()->fresh(), $request->user(), 'manual');
        } catch (Throwable $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'runs' => $this->latestRuns(),
            ], 422);
        }

        return response()->json([
            'message' => $result['message'] ?? 'Backup manuel termine.',
            'data' => $result,
            'runs' => $this->latestRuns(),
        ], ($result['status'] ?? null) === 'failed' ? 500 : 200);
    }

    public function runManualLocal(Request $request, SystemBackupService $service): JsonResponse
    {
        $this->authorizeOwner($request);

        $setting = BackupSetting::current()->fresh();
        app(ConfiguredBackupService::class)->applySettings($setting);
        $destination = $setting->local_enabled
            ? $setting->resolvedLocalPath()
            : storage_path('app/backup-temp/configured-backups');

        try {
            $result = $service->run($destination, true);
            $zipPath = (string) $result['zip_path'];
            $zipName = basename($zipPath);
            $size = (int) ($result['zip_size'] ?? @filesize($zipPath) ?: 0);

            $run = BackupRun::query()->create([
                'backup_setting_id' => $setting->id,
                'requested_by' => $request->user()->id,
                'trigger' => 'manual',
                'status' => 'success',
                'target_disks' => ['backup_local'],
                'filename' => $zipName,
                'size_bytes' => $size,
                'started_at' => now(),
                'finished_at' => now(),
                'duration_seconds' => 0,
                'message' => 'Backup local termine.',
                'metadata' => [
                    'engine' => 'system',
                    'local_path' => $zipPath,
                    'manifest' => $result['manifest'] ?? null,
                ],
            ]);

            BackupRun::pruneToLatestSuccessful(2);

            return response()->json([
                'message' => 'Backup local termine.',
                'data' => $run->fresh(['requester'])->toApiPayload(),
                'runs' => $this->latestRuns(),
            ]);
        } catch (Throwable $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'runs' => $this->latestRuns(),
            ], 422);
        }
    }

    public function testDrive(Request $request, ConfiguredBackupService $service): JsonResponse
    {
        $this->authorizeOwner($request);

        try {
            $service->testDrive(BackupSetting::current()->fresh());
        } catch (Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['message' => 'Connexion Google Drive validee.']);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function latestRuns(int $limit = 25): array
    {
        return BackupRun::query()
            ->with('requester')
            ->latest('started_at')
            ->latest('id')
            ->limit($limit)
            ->get()
            ->map(fn (BackupRun $run) => $run->toApiPayload())
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function settingPayload(Request $request, ?BackupSetting $setting = null): array
    {
        $payload = ($setting ?: BackupSetting::current()->fresh())->toApiPayload();
        $payload['next_backup_at'] = $this->nextBackupAt(
            $payload['daily_time'] ?? '02:00',
            $payload['schedule_frequency'] ?? 'daily',
            $payload['schedule_cron'] ?? null,
        );
        $payload['target_labels'] = $this->targetLabels($payload);

        return $payload;
    }

    private function nextBackupAt(string $dailyTime, string $frequency = 'daily', ?string $cron = null): ?string
    {
        if ($frequency === 'cron' && $cron) {
            try {
                $next = \Cron\CronExpression::factory($cron)->getNextRunDate();
                return $next->format('c');
            } catch (\Throwable) {
                return null;
            }
        }

        $parts = explode(':', $dailyTime);
        if (count($parts) !== 2) {
            return null;
        }

        $hour = (int) $parts[0];
        $minute = (int) $parts[1];

        if ($frequency === 'daily') {
            $today = now()->setTime($hour, $minute, 0);
            if ($today->isPast()) {
                $today->addDay();
            }
            return $today->toIso8601String();
        }

        $intervals = [
            'hourly' => 1,
            'every_2_hours' => 2,
            'every_3_hours' => 3,
            'every_6_hours' => 6,
            'every_12_hours' => 12,
        ];

        if (isset($intervals[$frequency])) {
            $interval = $intervals[$frequency];
            $next = now()->startOfHour()->addHours($interval);
            while ($next->isPast()) {
                $next->addHours($interval);
            }
            return $next->toIso8601String();
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return list<string>
     */
    private function targetLabels(array $payload): array
    {
        $labels = [];

        $freqLabels = [
            'daily' => 'Tous les jours',
            'hourly' => 'Toutes les heures',
            'every_2_hours' => 'Toutes les 2h',
            'every_3_hours' => 'Toutes les 3h',
            'every_6_hours' => 'Toutes les 6h',
            'every_12_hours' => 'Toutes les 12h',
            'cron' => 'Cron: '.($payload['schedule_cron'] ?? '?'),
        ];
        $freq = $payload['schedule_frequency'] ?? 'daily';
        $labels[] = 'Planification: '.($freqLabels[$freq] ?? $freq);

        if ($payload['local_enabled'] ?? false) {
            $labels[] = 'Local ('.($payload['resolved_local_path'] ?? 'defaut').')';
        }
        if ($payload['drive_enabled'] ?? false) {
            $driveStatus = ($payload['drive_ready'] ?? false) ? 'ok' : 'non configure';
            $labels[] = "Google Drive ({$driveStatus})";
        }

        return $labels ?: ['Aucune destination'];
    }

    private function authorizeOwner(Request $request): void
    {
        $user = $request->user();
        abort_if(
            ! $user || (string) $user->role !== 'super_admin'
            || strcasecmp((string) $user->email, self::OWNER_EMAIL) !== 0,
            403,
            'Acces reserve au compte backup autorise.',
        );
    }

    private function emptyToNull(mixed $value): ?string
    {
        $value = trim((string) ($value ?? ''));

        return $value === '' ? null : $value;
    }

    private function resolveBackupFilePath(BackupRun $run): ?string
    {
        $filename = $run->filename;
        if ($filename === null) {
            return null;
        }

        $candidates = [
            config('backup.destination_path'),
            storage_path('app/backups'),
            storage_path('app/backup-temp/configured-backups'),
        ];
        if ($run->metadata && isset($run->metadata['local_path'])) {
            $metaPath = (string) $run->metadata['local_path'];
            if (is_file($metaPath)) {
                return $metaPath;
            }
        }

        foreach ($candidates as $dir) {
            $full = rtrim((string) $dir, '\\/').DIRECTORY_SEPARATOR.$filename;
            if (is_file($full)) {
                return $full;
            }
        }

        return null;
    }
}