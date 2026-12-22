<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Mail\BackupComplete;
use App\Models\BackupRun;
use App\Models\BackupSetting;
use App\Services\ConfiguredBackupService;
use App\Services\SystemBackupService;
use App\Support\SuperAdminIdentity;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class BackupAdminController extends Controller
{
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
            'archive_password' => ['nullable', 'string', 'min:8', 'max:200'],
            'local_path' => ['nullable', 'string', 'max:500'],
            'auto_db_backup_path' => ['nullable', 'string', 'max:500'],
            'auto_db_backup_retention_days' => ['sometimes', 'integer', 'min:1', 'max:3650'],
            'auto_db_backup_compress' => ['sometimes', 'boolean'],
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
            'auto_db_backup_path' => $this->emptyToNull($validated['auto_db_backup_path'] ?? null),
            'auto_db_backup_retention_days' => (int) ($validated['auto_db_backup_retention_days'] ?? $setting->auto_db_backup_retention_days ?? 30),
            'auto_db_backup_compress' => $request->boolean('auto_db_backup_compress'),
            'local_enabled' => $request->boolean('local_enabled'),
            'drive_enabled' => $request->boolean('drive_enabled'),
            'notification_email' => $this->emptyToNull($validated['notification_email'] ?? null),
            'include_public_storage' => $request->boolean('include_public_storage'),
            'include_private_storage' => $request->boolean('include_private_storage'),
            'include_public_symlink' => $request->boolean('include_public_symlink'),
        ];

        if (($payload['local_enabled'] ?? false) && ! empty($payload['local_path'])) {
            $path = rtrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, (string) $payload['local_path']), DIRECTORY_SEPARATOR);
            if (! is_dir($path)) {
                @mkdir($path, 0775, true);
            }
            if (! is_dir($path) || ! is_writable($path)) {
                return response()->json([
                    'message' => "Le chemin de sauvegarde local est invalide ou non accessible : {$payload['local_path']}",
                    'data' => $this->settingPayload($request, $setting->fresh()),
                    'runs' => $this->latestRuns(),
                ], 422);
            }
        }

        if (! empty($payload['auto_db_backup_path'])) {
            $path = rtrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, (string) $payload['auto_db_backup_path']), DIRECTORY_SEPARATOR);
            if (! is_dir($path)) {
                @mkdir($path, 0775, true);
            }
            if (! is_dir($path) || ! is_writable($path)) {
                return response()->json([
                    'message' => "Le chemin de sauvegarde DB automatique est invalide ou non accessible : {$payload['auto_db_backup_path']}",
                    'data' => $this->settingPayload($request, $setting->fresh()),
                    'runs' => $this->latestRuns(),
                ], 422);
            }
        }

        foreach (['archive_password', 'google_client_id', 'google_client_secret', 'google_refresh_token'] as $key) {
            if ($request->filled($key)) {
                $payload[$key] = (string) $validated[$key];
            }
        }

        $setting->fill($payload)->save();

        try {
            app(ConfiguredBackupService::class)->applySettings($setting->fresh());
        } catch (Throwable $e) {
            return response()->json([
                'message' => 'Parametres enregistres, mais configuration invalide : '.$e->getMessage(),
                'data' => $this->settingPayload($request, $setting->fresh()),
                'runs' => $this->latestRuns(),
            ], 422);
        }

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

        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $contentType = $ext === 'sql' ? 'application/sql' : ($ext === 'gz' ? 'application/gzip' : 'application/zip');

        return response()->streamDownload(function () use ($path) {
            readfile($path);
        }, basename($path), [
            'Content-Type' => $contentType,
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

            BackupRun::pruneToLatestSuccessful(BackupRun::RETENTION_PAR_MOIS);

            return response()->json([
                'message' => 'Backup local termine.',
                'data' => $run->fresh(['requester'])->toApiPayload(),
                'runs' => $this->latestRuns(),
            ]);
        } catch (Throwable $e) {
            // Journalise l'échec (état failed) et notifie par email — même
            // règle que ConfiguredBackupService::run : uniquement en cas d'échec.
            $failedRun = BackupRun::query()->create([
                'backup_setting_id' => $setting->id,
                'requested_by' => $request->user()->id,
                'trigger' => 'manual',
                'status' => 'failed',
                'target_disks' => ['backup_local'],
                'started_at' => now(),
                'finished_at' => now(),
                'duration_seconds' => 0,
                'message' => \Illuminate\Support\Str::limit($e->getMessage(), 500, '...'),
                'metadata' => [
                    'engine' => 'system',
                    'error' => \Illuminate\Support\Str::limit($e->getMessage(), 1500, '...'),
                ],
            ]);

            app(ConfiguredBackupService::class)->notifyFailure($setting, $failedRun);

            return response()->json([
                'message' => $e->getMessage(),
                'data' => $failedRun->fresh(['requester'])->toApiPayload(),
                'runs' => $this->latestRuns(),
            ], 422);
        }
    }

    public function testAutoDbPath(Request $request): JsonResponse
    {
        $this->authorizeOwner($request);

        $setting = BackupSetting::current();
        $path = $setting->resolvedAutoDbBackupPath();
        if (! is_dir($path)) {
            @mkdir($path, 0775, true);
        }
        if (! is_dir($path)) {
            return response()->json(['message' => "Impossible de créer le dossier : {$path}"], 422);
        }
        if (! is_writable($path)) {
            return response()->json(['message' => "Le dossier n'est pas modifiable : {$path}"], 422);
        }

        return response()->json(['message' => "Dossier accessible et modifiable : {$path}"]);
    }

    public function runManualDb(Request $request, SystemBackupService $service): JsonResponse
    {
        $this->authorizeOwner($request);

        $startedAt = now();
        $setting = BackupSetting::current();
        $run = BackupRun::query()->create([
            'backup_setting_id' => $setting->id,
            'requested_by' => $request->user()->id,
            'trigger' => 'manual_db',
            'status' => 'running',
            'target_disks' => ['local_db'],
            'started_at' => $startedAt,
            'message' => 'Sauvegarde manuelle de la base en cours.',
            'metadata' => ['engine' => 'db_only'],
        ]);

        try {
            $result = $service->runDatabaseOnly();
            $finishedAt = now();
            $run->fill([
                'status' => 'success',
                'filename' => $result['filename'],
                'size_bytes' => $result['size'],
                'finished_at' => $finishedAt,
                'duration_seconds' => max(0, $startedAt->diffInSeconds($finishedAt)),
                'message' => 'Sauvegarde manuelle de la base terminée.',
                'metadata' => array_merge($run->metadata ?? [], [
                    'engine' => 'db_only',
                    'local_path' => $result['path'],
                ]),
            ])->save();

            return response()->json([
                'message' => 'Sauvegarde de la base terminée.',
                'data' => $run->fresh(['requester'])->toApiPayload(),
                'runs' => $this->latestRuns(),
            ]);
        } catch (Throwable $e) {
            $finishedAt = now();
            $run->fill([
                'status' => 'failed',
                'finished_at' => $finishedAt,
                'duration_seconds' => max(0, $startedAt->diffInSeconds($finishedAt)),
                'message' => \Illuminate\Support\Str::limit($e->getMessage(), 500, '...'),
                'metadata' => array_merge($run->metadata ?? [], [
                    'engine' => 'db_only',
                    'error' => \Illuminate\Support\Str::limit($e->getMessage(), 1500, '...'),
                ]),
            ])->save();

            app(ConfiguredBackupService::class)->notifyFailure($setting, $run);

            return response()->json([
                'message' => $e->getMessage(),
                'data' => $run->fresh(['requester'])->toApiPayload(),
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
     * Test de l'email de notification d'échec : envoie un email de test réel
     * (aucune sauvegarde créée, aucune archive) vers l'adresse configurée,
     * avec retour d'erreur SMTP transparent (contrairement au flux réel,
     * best-effort silencieux).
     */
    public function testMail(Request $request): JsonResponse
    {
        $this->authorizeOwner($request);

        $setting = BackupSetting::current()->fresh();
        $email = SuperAdminIdentity::notificationEmail($setting->notification_email);
        if (! $email) {
            return response()->json([
                'message' => "Aucune adresse de notification configurée : renseignez « E-mail de notification » et enregistrez la configuration.",
            ], 422);
        }

        $run = (new BackupRun)->forceFill([
            'trigger' => 'manual',
            'status' => 'failed',
            'target_disks' => ['backup_local'],
            'filename' => 'email-de-test.txt',
            'started_at' => now(),
            'finished_at' => now(),
            'duration_seconds' => 0,
            'message' => 'Email de test : ceci est un essai de la notification, aucune sauvegarde réelle n\'a échoué.',
            'metadata' => ['engine' => 'test-mail'],
        ]);

        try {
            Mail::to($email)->send(new BackupComplete($run));
        } catch (Throwable $e) {
            $erreur = \Illuminate\Support\Str::limit($e->getMessage(), 500, '...');
            $piste = config('mail.default') === 'log'
                ? 'Attention : MAIL_MAILER=log dans .env — vérifiez SMTP puis relancez « php artisan optimize:clear ».'
                : "Vérifiez les réglages MAIL_* dans .env (smtp/587, mot de passe d'application) et relancez « php artisan optimize:clear ».";

            return response()->json([
                'message' => 'Échec de l\'envoi de l\'email de test : '.$erreur.' — '.$piste,
            ], 500);
        }

        // Mode log (aucun SMTP configuré) : l'email existe mais n'est pas réellement parti.
        if (config('mail.default') === 'log') {
            return response()->json([
                'message' => "Email de test écrit dans le log local (storage/logs) au lieu d'être envoyé : MAIL_MAILER=log dans .env. Configurez le SMTP puis « php artisan optimize:clear ».",
            ], 422);
        }

        return response()->json([
            'message' => "Email de test envoyé à {$email} : la notification d'échec est opérationnelle.",
        ]);
    }

    /**
     * Test guide de restauration : verifie qu'une archive ZIP est lisible,
     * contient un manifeste valide, un dump de base non vide et des fichiers.
     * Aucune ecriture en base, aucune restauration reelle.
     */
    public function testRestore(Request $request, BackupRun $backupRun): JsonResponse
    {
        $this->authorizeOwner($request);

        $path = $this->resolveBackupFilePath($backupRun);
        if ($path === null || ! is_file($path)) {
            return response()->json([
                'ok' => false,
                'message' => 'Fichier archive introuvable sur le disque.',
                'checks' => [[
                    'label' => 'Fichier present',
                    'ok' => false,
                    'detail' => 'Aucune archive trouvee pour cette sauvegarde.',
                ]],
            ], 404);
        }

        $checks = [];
        $checks[] = ['label' => 'Fichier present', 'ok' => true, 'detail' => basename($path).' ('.filesize($path).' octets)'];

        $password = '';
        try {
            $password = app(SystemBackupService::class)->resolveArchivePassword();
        } catch (Throwable) {
            $password = '';
        }

        $entries = [];
        $manifestRaw = null;
        $encryptedLabel = 'ZIP';

        if (SystemBackupService::sevenZipBinary() !== null) {
            $archiveTest = SystemBackupService::testArchiveWith7Zip($path, $password);
            if (! $archiveTest['ok']) {
                $detail = $archiveTest['error'] !== ''
                    ? \Illuminate\Support\Str::limit($archiveTest['error'], 300, '...')
                    : 'Archive chiffrée illisible ou mot de passe incorrect.';
                $checks[] = ['label' => 'Archive ZIP lisible', 'ok' => false, 'detail' => $detail];

                return response()->json(['ok' => false, 'message' => 'Archive ZIP corrompue ou mot de passe incorrect.', 'checks' => $checks]);
            }
            $entries = $archiveTest['entries'];
            $encryptedLabel = 'ZIP chiffré AES-256';
            $manifestRaw = SystemBackupService::extractFileWith7Zip($path, $password, 'manifest.json');
        } else {
            if (! class_exists(\ZipArchive::class)) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Extension PHP zip indisponible sur le serveur.',
                    'checks' => $checks,
                ], 422);
            }

            $zip = new \ZipArchive();
            $opened = $zip->open($path, \ZipArchive::CHECKCONS);
            if ($opened !== true) {
                $checks[] = ['label' => 'Archive ZIP lisible', 'ok' => false, 'detail' => 'Ouverture impossible (code '.$opened.').'];

                return response()->json(['ok' => false, 'message' => 'Archive ZIP corrompue ou illisible.', 'checks' => $checks]);
            }
            if ($password !== '') {
                $zip->setPassword($password);
            }
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $name = (string) $zip->getNameIndex($i);
                $stat = $zip->statIndex($i);
                $entries[] = [
                    'name' => $name,
                    'size' => (int) ($stat['size'] ?? 0),
                    'is_dir' => str_ends_with($name, '/'),
                ];
                if ($name === 'manifest.json') {
                    $raw = $zip->getFromIndex($i);
                    $manifestRaw = is_string($raw) ? $raw : null;
                }
            }
            $zip->close();
        }

        $checks[] = ['label' => 'Archive ZIP lisible', 'ok' => true, 'detail' => count($entries).' entree(s) — '.$encryptedLabel];

        $traversal = false;
        $manifestData = is_string($manifestRaw) ? json_decode($manifestRaw, true) : null;
        $hasManifest = is_string($manifestRaw);
        $storageFiles = 0;
        $dbEntries = [];
        foreach ($entries as $entry) {
            $name = (string) $entry['name'];
            if (str_contains($name, '../') || str_starts_with($name, '/') || preg_match('/^[A-Za-z]:/', $name)) {
                $traversal = true;
            }
            if (str_starts_with($name, 'database/') && ! $entry['is_dir'] && (int) $entry['size'] > 0) {
                $dbEntries[] = $name;
            }
            if (str_starts_with($name, 'storage/') && ! $entry['is_dir'] && ! str_ends_with($name, '/')) {
                $storageFiles++;
            }
        }

        $checks[] = ['label' => 'Chemins sans traversee', 'ok' => ! $traversal, 'detail' => $traversal ? 'Entree suspecte detectee.' : 'Aucun chemin relatif dangereux.'];
        $checks[] = ['label' => 'Manifeste valide', 'ok' => $hasManifest && is_array($manifestData), 'detail' => is_array($manifestData) ? ('Cree le '.($manifestData['created_at'] ?? '?').' — '.($manifestData['db_connection'] ?? '?')) : 'manifest.json absent ou invalide.'];
        $checks[] = ['label' => 'Dump base de donnees', 'ok' => count($dbEntries) > 0, 'detail' => count($dbEntries) > 0 ? implode(', ', $dbEntries) : 'Aucun fichier de dump non vide.'];
        $checks[] = ['label' => 'Fichiers stockes', 'ok' => $storageFiles > 0, 'detail' => $storageFiles.' fichier(s) dans storage/'];

        $ok = ! in_array(false, array_column($checks, 'ok'), true);

        return response()->json([
            'ok' => $ok,
            'message' => $ok ? 'Archive exploitable : tous les controles sont OK.' : 'Archive non exploitable : un ou plusieurs controles ont echoue.',
            'checks' => $checks,
            'run' => $backupRun->toApiPayload(),
        ]);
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
        $lastAutoDb = BackupRun::query()
            ->where('trigger', 'auto_db')
            ->where('status', 'success')
            ->latest('started_at')
            ->latest('id')
            ->first();
        $payload['last_auto_db_backup'] = $lastAutoDb ? $lastAutoDb->toApiPayload() : null;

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
        abort_if(
            ! SuperAdminIdentity::is($request->user()),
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