<?php

namespace App\Support;

use Spatie\Backup\BackupDestination\BackupCollection;
use Spatie\Backup\Tasks\Cleanup\CleanupStrategy;

/**
 * Stratégie de nettoyage Spatie neutralisée : ne supprime AUCUN fichier,
 * même si `php artisan backup:clean` est lancé manuellement.
 *
 * La conservation est pilotée exclusivement par la rotation mensuelle :
 *   · BackupRun::pruneToLatestSuccessful()   → les 2 dernières du mois courant ;
 *   · SystemBackupService::pruneOldBackups() → idem sur les fichiers du moteur « system ».
 *
 * Une stratégie Spatie par jours/semaines (7 j / 30 j / 8 semaines) supprimerait
 * les archives des mois antérieurs et ferait perdre la garantie « les mois
 * clôturés ne sont jamais écrasés ».
 */
class BackupNoCleanupStrategy extends CleanupStrategy
{
    public function deleteOldBackups(BackupCollection $backups): void
    {
        // Volontairement vide : la rotation mensuelle est assurée ailleurs.
    }
}
