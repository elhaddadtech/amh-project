<?php

namespace App\Models;

use App\Casts\EncryptedOrNull;
use App\Support\SuperAdminIdentity;
use Illuminate\Database\Eloquent\Model;

class BackupSetting extends Model
{
    public const SINGLETON_ID = 1;

    protected $fillable = [
        'enabled',
        'daily_time',
        'schedule_frequency',
        'schedule_cron',
        'retention_days',
        'filename_prefix',
        'archive_password',
        'local_path',
        'auto_db_backup_path',
        'auto_db_backup_retention_days',
        'auto_db_backup_compress',
        'local_enabled',
        'drive_enabled',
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
        'auto_db_backup_retention_days' => 'integer',
        'auto_db_backup_compress' => 'boolean',
        'local_enabled' => 'boolean',
        'drive_enabled' => 'boolean',
        'archive_password' => EncryptedOrNull::class,
        'google_client_id' => EncryptedOrNull::class,
        'google_client_secret' => EncryptedOrNull::class,
        'google_refresh_token' => EncryptedOrNull::class,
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
            'schedule_frequency' => 'daily',
            'schedule_cron' => null,
            'retention_days' => 30,
            'filename_prefix' => 'amh-backup',
            'archive_password' => null,
            'local_path' => null,
            'auto_db_backup_path' => null,
            'auto_db_backup_retention_days' => 30,
            'auto_db_backup_compress' => false,
            'local_enabled' => true,
            'drive_enabled' => false,
            'notification_email' => SuperAdminIdentity::localEmail(),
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

    public function resolvedAutoDbBackupPath(): string
    {
        $path = trim((string) ($this->auto_db_backup_path ?: ''));
        if ($path === '') {
            $path = storage_path('app/backups/db-auto');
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

        return filled($this->google_client_id)
            && filled($this->google_client_secret)
            && filled($this->google_refresh_token);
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
        return [
            'driver' => 'google',
            'folder_id' => 'root',
            'visibility' => 'private',
            'throw' => true,
            'client_id' => $this->google_client_id,
            'client_secret' => $this->google_client_secret,
            'refresh_token' => $this->google_refresh_token,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toApiPayload(): array
    {
        return [
            'enabled' => $this->enabled,
            'daily_time' => $this->daily_time,
            'schedule_frequency' => $this->schedule_frequency ?? 'daily',
            'schedule_cron' => $this->schedule_cron,
            'retention_days' => $this->retention_days,
            'filename_prefix' => $this->filename_prefix,
            'archive_password' => (string) $this->archive_password,
            'archive_password_configured' => filled($this->archive_password) || filled(config('backup.archive_password')),
            'archive_encryption' => 'AES-256',
            'local_path' => $this->local_path,
            'auto_db_backup_path' => $this->auto_db_backup_path,
            'auto_db_backup_retention_days' => $this->auto_db_backup_retention_days ?? 30,
            'auto_db_backup_compress' => (bool) $this->auto_db_backup_compress,
            'resolved_auto_db_backup_path' => $this->resolvedAutoDbBackupPath(),
            'resolved_local_path' => $this->resolvedLocalPath(),
            'local_enabled' => $this->local_enabled,
            'drive_enabled' => $this->drive_enabled,
            'google_client_id' => (string) $this->google_client_id,
            'google_client_secret' => (string) $this->google_client_secret,
            'google_refresh_token' => (string) $this->google_refresh_token,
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