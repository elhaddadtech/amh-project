<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BackupSetting extends Model
{
    public const SINGLETON_ID = 1;

    protected $fillable = [
        'enabled',
        'daily_time',
        'retention_days',
        'filename_prefix',
        'local_path',
        'local_enabled',
        'drive_enabled',
        'drive_account_email',
        'drive_folder_id',
        'drive_auth_type',
        'drive_service_account_path',
        'google_client_id',
        'google_client_secret',
        'google_refresh_token',
        'notification_email',
        'include_public_storage',
        'include_private_storage',
        'include_public_symlink',
    ];

    protected $casts = [
        'enabled' => 'boolean',
        'retention_days' => 'integer',
        'local_enabled' => 'boolean',
        'drive_enabled' => 'boolean',
        'google_client_id' => 'encrypted',
        'google_client_secret' => 'encrypted',
        'google_refresh_token' => 'encrypted',
        'include_public_storage' => 'boolean',
        'include_private_storage' => 'boolean',
        'include_public_symlink' => 'boolean',
    ];

    public static function current(): self
    {
        return self::query()->firstOrCreate(
            ['id' => self::SINGLETON_ID],
            self::defaults(),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public static function defaults(): array
    {
        return [
            'enabled' => false,
            'daily_time' => '02:00',
            'retention_days' => 30,
            'filename_prefix' => 'amh-backup',
            'local_path' => null,
            'local_enabled' => true,
            'drive_enabled' => false,
            'drive_account_email' => null,
            'drive_folder_id' => null,
            'drive_auth_type' => 'service_account',
            'drive_service_account_path' => null,
            'notification_email' => 'a.elhaddad@uca.ac.ma',
            'include_public_storage' => true,
            'include_private_storage' => true,
            'include_public_symlink' => false,
        ];
    }

    public function resolvedLocalPath(): string
    {
        $path = trim((string) ($this->local_path ?: config('backup.destination_path', '')));
        if ($path === '') {
            $path = storage_path('app/backups');
        }

        return rtrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $path), DIRECTORY_SEPARATOR);
    }

    /**
     * @return list<string>
     */
    public function targetDisks(): array
    {
        $disks = [];
        if ($this->local_enabled) {
            $disks[] = 'backup_local';
        }
        if ($this->drive_enabled && $this->hasDriveCredentials()) {
            $disks[] = 'google';
        }

        return $disks !== [] ? $disks : ['backup_local'];
    }

    public function hasDriveCredentials(): bool
    {
        if (! $this->drive_enabled) {
            return false;
        }
        if ($this->drive_auth_type === 'oauth') {
            return filled($this->google_client_id)
                && filled($this->google_client_secret)
                && filled($this->google_refresh_token);
        }

        return filled($this->drive_service_account_path)
            && is_file((string) $this->drive_service_account_path)
            && ! $this->serviceAccountTargetsMyDriveRoot();
    }

    public function serviceAccountTargetsMyDriveRoot(): bool
    {
        return $this->drive_auth_type === 'service_account'
            && in_array(strtolower(trim((string) ($this->drive_folder_id ?: 'root'))), ['', 'root', '/'], true);
    }

    /**
     * @return list<string>
     */
    public function includePaths(): array
    {
        $paths = [];
        if ($this->include_public_storage) {
            $paths[] = storage_path('app/public');
        }
        if ($this->include_private_storage) {
            $paths[] = storage_path('app/private');
        }
        if ($this->include_public_symlink && is_dir(public_path('storage'))) {
            $paths[] = public_path('storage');
        }

        return array_values(array_filter($paths, fn (string $path) => is_dir($path)));
    }

    /**
     * @return array<string, mixed>
     */
    public function googleDiskConfig(): array
    {
        $config = [
            'driver' => 'google',
            'folder_id' => $this->drive_folder_id ?: 'root',
            'visibility' => 'private',
            'throw' => true,
        ];

        if ($this->drive_auth_type === 'oauth') {
            $config['client_id'] = $this->google_client_id;
            $config['client_secret'] = $this->google_client_secret;
            $config['refresh_token'] = $this->google_refresh_token;
        } else {
            $config['service_account'] = $this->drive_service_account_path;
        }

        return $config;
    }

    /**
     * @return array<string, mixed>
     */
    public function toApiPayload(): array
    {
        return [
            'enabled' => $this->enabled,
            'daily_time' => $this->daily_time,
            'retention_days' => $this->retention_days,
            'filename_prefix' => $this->filename_prefix,
            'local_path' => $this->local_path,
            'resolved_local_path' => $this->resolvedLocalPath(),
            'local_enabled' => $this->local_enabled,
            'drive_enabled' => $this->drive_enabled,
            'drive_account_email' => $this->drive_account_email,
            'drive_folder_id' => $this->drive_folder_id,
            'drive_auth_type' => $this->drive_auth_type,
            'drive_service_account_configured' => filled($this->drive_service_account_path)
                && is_file((string) $this->drive_service_account_path),
            'service_account_needs_shared_drive' => $this->serviceAccountTargetsMyDriveRoot(),
            'oauth_configured' => filled($this->google_client_id)
                && filled($this->google_client_secret)
                && filled($this->google_refresh_token),
            'drive_ready' => $this->hasDriveCredentials(),
            'notification_email' => $this->notification_email,
            'include_public_storage' => $this->include_public_storage,
            'include_private_storage' => $this->include_private_storage,
            'include_public_symlink' => $this->include_public_symlink,
            'target_disks' => $this->targetDisks(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
