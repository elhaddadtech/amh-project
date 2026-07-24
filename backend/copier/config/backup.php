<?php

/**
 * Sauvegarde système AMH (base de données + fichiers).
 *
 * Configurer le chemin dans .env :
 *   BACKUP_PATH=D:/AMH-Backups
 *
 * Lancer : php artisan backup:system
 */
return [

    /** Dossier où seront créés les fichiers .zip */
    'destination_path' => env('BACKUP_PATH', storage_path('app/backups')),

    /** Préfixe des fichiers zip : amh-backup-2026-06-14_020000.zip */
    'prefix' => env('BACKUP_PREFIX', 'amh-backup'),

    /** Nombre de jours de conservation (0 = ne jamais supprimer automatiquement) */
    'retention_days' => (int) env('BACKUP_RETENTION_DAYS', 30),

    /** Planification automatique (nécessite le cron / planificateur Windows) */
    'auto_enabled' => (bool) env('BACKUP_AUTO_ENABLED', false),
    'auto_time' => env('BACKUP_AUTO_TIME', '02:00'),

    /**
     * Dossiers à inclure dans le zip (clé => chemin absolu).
     * Seuls les dossiers existants sont copiés.
     */
    'include_paths' => [
        'photos' => storage_path('app/public/photos'),
        'signatures' => storage_path('app/public/signatures'),
        'uploads' => storage_path('app/public/uploads'),
        'private' => storage_path('app/private'),
    ],

];
