<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BackupRun;
use App\Models\BackupSetting;
use App\Services\ConfiguredBackupService;
use App\Services\SystemBackupService;
use App\Models\User;
use Google\Client as GoogleClient;
use Google\Service\Drive as GoogleDriveService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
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
            'daily_time' => ['required', 'date_format:H:i'],
            'retention_days' => ['required', 'integer', 'min:1', 'max:365'],
            'filename_prefix' => ['required', 'string', 'max:80', 'regex:/^[A-Za-z0-9._-]+$/'],
            'local_path' => ['nullable', 'string', 'max:500'],
            'local_enabled' => ['sometimes', 'boolean'],
            'drive_enabled' => ['sometimes', 'boolean'],
            'drive_account_email' => ['nullable', 'email', 'max:255'],
            'drive_folder_id' => ['nullable', 'string', 'max:255'],
            'drive_auth_type' => ['required', Rule::in(['service_account', 'oauth'])],
            'service_account_json' => ['nullable', 'file', 'mimes:json,txt', 'max:2048'],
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
            'daily_time' => $validated['daily_time'],
            'retention_days' => (int) $validated['retention_days'],
            'filename_prefix' => trim((string) $validated['filename_prefix']),
            'local_path' => $this->emptyToNull($validated['local_path'] ?? null),
            'local_enabled' => $request->boolean('local_enabled'),
            'drive_enabled' => $request->boolean('drive_enabled'),
            'drive_account_email' => $this->emptyToNull($validated['drive_account_email'] ?? null),
            'drive_folder_id' => $this->emptyToNull($validated['drive_folder_id'] ?? null),
            'drive_auth_type' => $validated['drive_auth_type'],
            'notification_email' => $this->emptyToNull($validated['notification_email'] ?? null),
            'include_public_storage' => $request->boolean('include_public_storage'),
            'include_private_storage' => $request->boolean('include_private_storage'),
            'include_public_symlink' => $request->boolean('include_public_symlink'),
        ];

        if ($request->hasFile('service_account_json')) {
            $directory = storage_path('app/private/google-drive');
            File::ensureDirectoryExists($directory);
            $target = $directory.DIRECTORY_SEPARATOR.'service-account.json';
            $request->file('service_account_json')->move($directory, 'service-account.json');
            $payload['drive_service_account_path'] = $target;
            $clientEmail = $this->serviceAccountEmailFromJson($target);
            if ($clientEmail && empty($payload['drive_account_email'])) {
                $payload['drive_account_email'] = $clientEmail;
            }
        }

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

    public function oauthStart(Request $request): JsonResponse
    {
        $this->authorizeOwner($request);

        $setting = BackupSetting::current()->fresh();
        if (! filled($setting->google_client_id) || ! filled($setting->google_client_secret)) {
            return response()->json([
                'message' => 'Renseignez et enregistrez Google client ID et Google client secret avant de generer le refresh token.',
            ], 422);
        }

        $redirectUri = $this->oauthRedirectUri($request);
        $state = Crypt::encryptString(json_encode([
            'user_id' => $request->user()->id,
            'email' => $request->user()->email,
            'expires_at' => now()->addMinutes(15)->timestamp,
            'nonce' => Str::random(32),
        ], JSON_THROW_ON_ERROR));

        $client = $this->oauthClient($setting, $redirectUri);
        $client->setState($state);

        return response()->json([
            'authorization_url' => $client->createAuthUrl(),
            'redirect_uri' => $redirectUri,
        ]);
    }

    public function oauthCallback(Request $request)
    {
        $error = $request->query('error');
        if ($error) {
            return $this->oauthHtml("Autorisation Google annulee ou refusee : {$error}", false);
        }

        $code = trim((string) $request->query('code'));
        $state = trim((string) $request->query('state'));
        if ($code === '' || $state === '') {
            return $this->oauthHtml('Code OAuth ou state manquant.', false);
        }

        try {
            $payload = json_decode(Crypt::decryptString($state), true, 512, JSON_THROW_ON_ERROR);
        } catch (Throwable) {
            return $this->oauthHtml('Lien OAuth invalide ou expire.', false);
        }

        if ((int) ($payload['expires_at'] ?? 0) < now()->timestamp) {
            return $this->oauthHtml('Lien OAuth expire. Relancez depuis la page Backups.', false);
        }

        $user = User::query()->find((int) ($payload['user_id'] ?? 0));
        if (! $user || (string) $user->role !== 'super_admin' || strcasecmp((string) $user->email, self::OWNER_EMAIL) !== 0) {
            return $this->oauthHtml('Compte non autorise pour enregistrer le token Drive.', false);
        }

        $setting = BackupSetting::current()->fresh();
        try {
            $client = $this->oauthClient($setting, $this->oauthRedirectUri($request));
            $token = $client->fetchAccessTokenWithAuthCode($code);
        } catch (Throwable $e) {
            return $this->oauthHtml('Echec echange OAuth : '.$e->getMessage(), false);
        }

        if (! empty($token['error'])) {
            return $this->oauthHtml('Echec OAuth : '.($token['error_description'] ?? $token['error']), false);
        }

        $refreshToken = (string) ($token['refresh_token'] ?? '');
        if ($refreshToken === '') {
            return $this->oauthHtml(
                "Google n'a pas renvoye de refresh token. Supprimez l'acces deja accorde dans le compte Google, puis relancez avec consentement.",
                false,
            );
        }

        $setting->forceFill([
            'drive_auth_type' => 'oauth',
            'google_refresh_token' => $refreshToken,
            'drive_enabled' => true,
        ])->save();

        return $this->oauthHtml('Refresh token Google Drive enregistre. Vous pouvez fermer cette fenetre et cliquer Recharger.', true);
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
        $payload['oauth_redirect_uri'] = $this->oauthRedirectUri($request);

        return $payload;
    }

    private function oauthRedirectUri(Request $request): string
    {
        return rtrim($request->getSchemeAndHttpHost(), '/').'/api/google-drive/oauth/callback';
    }

    private function oauthClient(BackupSetting $setting, string $redirectUri): GoogleClient
    {
        $client = new GoogleClient();
        $client->setApplicationName(config('app.name', 'AMH'));
        $client->setClientId((string) $setting->google_client_id);
        $client->setClientSecret((string) $setting->google_client_secret);
        $client->setRedirectUri($redirectUri);
        $client->setScopes([GoogleDriveService::DRIVE]);
        $client->setAccessType('offline');
        $client->setPrompt('consent');
        $client->setIncludeGrantedScopes(true);

        return $client;
    }

    private function oauthHtml(string $message, bool $success)
    {
        $title = $success ? 'OAuth Drive OK' : 'OAuth Drive erreur';
        $color = $success ? '#15803d' : '#b91c1c';
        $safeMessage = e($message);

        return response(<<<HTML
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <title>{$title}</title>
  <style>
    body { font-family: Arial, sans-serif; padding: 32px; background: #f8fafc; color: #0f172a; }
    .box { max-width: 720px; margin: 0 auto; background: #fff; border: 1px solid #e2e8f0; border-radius: 8px; padding: 24px; }
    h1 { color: {$color}; margin-top: 0; }
  </style>
</head>
<body>
  <div class="box">
    <h1>{$title}</h1>
    <p>{$safeMessage}</p>
    <p>Retournez dans AMH Controle, page Backups systeme.</p>
  </div>
</body>
</html>
HTML)->header('Content-Type', 'text/html; charset=UTF-8');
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

    private function serviceAccountEmailFromJson(string $path): ?string
    {
        try {
            $data = json_decode(File::get($path), true, 512, JSON_THROW_ON_ERROR);
        } catch (Throwable) {
            return null;
        }

        $email = trim((string) ($data['client_email'] ?? ''));

        return filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : null;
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
