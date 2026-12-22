<?php

use Spatie\Backup\Notifications\Notifiable;
use Spatie\Backup\Notifications\Notifications\BackupHasFailedNotification;
use Spatie\Backup\Notifications\Notifications\BackupWasSuccessfulNotification;
use Spatie\Backup\Notifications\Notifications\CleanupHasFailedNotification;
use Spatie\Backup\Notifications\Notifications\CleanupWasSuccessfulNotification;
use Spatie\Backup\Notifications\Notifications\HealthyBackupWasFoundNotification;
use Spatie\Backup\Notifications\Notifications\UnhealthyBackupWasFoundNotification;
use Spatie\Backup\Tasks\Monitor\HealthChecks\MaximumAgeInDays;
use Spatie\Backup\Tasks\Monitor\HealthChecks\MaximumStorageInMegabytes;

$backupDisks = array_values(array_filter(array_map(
    'trim',
    explode(',', (string) env('BACKUP_DISKS', 'backup_local')),
)));

return [

    /*
    |--------------------------------------------------------------------------
    | Compatibilite commande maison AMH: backup:system
    |--------------------------------------------------------------------------
    */

    'destination_path' => env('BACKUP_PATH', storage_path('app/backups')),
    'prefix' => env('BACKUP_PREFIX', 'amh-backup'),
    'archive_password' => env('BACKUP_ARCHIVE_PASSWORD'),
    'retention_days' => (int) env('BACKUP_RETENTION_DAYS', 30),
    'auto_enabled' => (bool) env('BACKUP_AUTO_ENABLED', false),
    'auto_time' => env('BACKUP_AUTO_TIME', '02:00'),
    'include_paths' => [
        'public_storage' => storage_path('app/public'),
        'private_storage' => storage_path('app/private'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Spatie Laravel Backup
    |--------------------------------------------------------------------------
    */

    'backup' => [
        'name' => env('BACKUP_NAME', env('APP_NAME', 'AMH')),

        'source' => [
            'files' => [
                'include' => [
                    storage_path('app/public'),
                    storage_path('app/private'),
                ],
                'exclude' => [
                    storage_path('app/backups'),
                    storage_path('app/backup-temp'),
                    storage_path('app/codex-pagecheck'),
                    storage_path('framework'),
                    storage_path('logs'),
                ],
                'follow_links' => false,
                'ignore_unreadable_directories' => true,
                'relative_path' => base_path(),
            ],
            'databases' => [
                env('DB_CONNECTION', 'sqlite'),
            ],
        ],

        'database_dump_compressor' => null,
        'database_dump_file_timestamp_format' => 'Y-m-d-H-i-s',
        'database_dump_filename_base' => 'connection',
        'database_dump_file_extension' => '',

        'destination' => [
            'compression_method' => ZipArchive::CM_DEFAULT,
            'compression_level' => 6,
            'filename_prefix' => env('BACKUP_PREFIX', 'amh-backup').'-',
            'disks' => $backupDisks !== [] ? $backupDisks : ['backup_local'],
            'continue_on_failure' => false,
        ],

        'temporary_directory' => storage_path('app/backup-temp'),
        'password' => env('BACKUP_ARCHIVE_PASSWORD'),
        'encryption' => env('BACKUP_ARCHIVE_ENCRYPTION', 'aes256'),
        'verify_backup' => true,
        'tries' => 1,
        'retry_delay' => 0,
    ],

    'notifications' => [
        'notifications' => [
            BackupHasFailedNotification::class => ['mail'],
            UnhealthyBackupWasFoundNotification::class => ['mail'],
            CleanupHasFailedNotification::class => ['mail'],
            BackupWasSuccessfulNotification::class => ['mail'],
            HealthyBackupWasFoundNotification::class => ['mail'],
            CleanupWasSuccessfulNotification::class => ['mail'],
        ],
        'notifiable' => Notifiable::class,
        'mail' => [
            'to' => env('BACKUP_NOTIFICATION_EMAIL', env('SUPER_ADMIN_EMAIL', 'superadmin@amh.local')),
            'from' => [
                'address' => env('MAIL_FROM_ADDRESS', 'hello@example.com'),
                'name' => env('MAIL_FROM_NAME', 'AMH'),
            ],
        ],
        'slack' => [
            'webhook_url' => '',
            'channel' => null,
            'username' => null,
            'icon' => null,
        ],
        'discord' => [
            'webhook_url' => '',
            'username' => '',
            'avatar_url' => '',
        ],
        'webhook' => [
            'url' => '',
        ],
    ],

    'log_channel' => null,

    'monitor_backups' => [
        [
            'name' => env('BACKUP_NAME', env('APP_NAME', 'AMH')),
            'disks' => $backupDisks !== [] ? $backupDisks : ['backup_local'],
            'health_checks' => [
                MaximumAgeInDays::class => (int) env('BACKUP_MONITOR_MAX_AGE_DAYS', 2),
                MaximumStorageInMegabytes::class => (int) env('BACKUP_MONITOR_MAX_STORAGE_MB', 10000),
            ],
        ],
    ],

    'cleanup' => [
        // Stratégie no-op : aucun fichier n'est supprimé par le cleanup Spatie.
        // La conservation est assurée par la rotation mensuelle
        // (BackupRun::pruneToLatestSuccessful / SystemBackupService::pruneOldBackups) :
        // 2 dernières archives du mois courant, mois clôturés conservés pour toujours.
        'strategy' => \App\Support\BackupNoCleanupStrategy::class,
        'default_strategy' => [
            'keep_all_backups_for_days' => (int) env('BACKUP_KEEP_ALL_DAYS', 7),
            'keep_daily_backups_for_days' => (int) env('BACKUP_RETENTION_DAYS', 30),
            'keep_weekly_backups_for_weeks' => (int) env('BACKUP_KEEP_WEEKLY_WEEKS', 8),
            'keep_monthly_backups_for_months' => (int) env('BACKUP_KEEP_MONTHLY_MONTHS', 4),
            'keep_yearly_backups_for_years' => (int) env('BACKUP_KEEP_YEARLY_YEARS', 2),
            'delete_oldest_backups_when_using_more_megabytes_than' => (int) env('BACKUP_DELETE_OLDEST_WHEN_MB', 10000),
        ],
        'tries' => 1,
        'retry_delay' => 0,
    ],
];
