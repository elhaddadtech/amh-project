<?php

use App\Support\SuperAdminIdentity;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * La vraie adresse du super admin ne doit vivre que dans .env : elle ne
     * doit plus être stockée dans backup_settings. L'alias technique est
     * traduit vers l'adresse réelle au moment de l'envoi (voir
     * SuperAdminIdentity::notificationEmail()).
     */
    public function up(): void
    {
        $real = SuperAdminIdentity::email();
        if ($real === null) {
            return;
        }

        DB::table('backup_settings')
            ->whereRaw('LOWER(notification_email) = ?', [strtolower($real)])
            ->update([
                'notification_email' => SuperAdminIdentity::localEmail(),
                'updated_at' => now(),
            ]);
    }

    public function down(): void
    {
        $real = SuperAdminIdentity::email();
        if ($real === null) {
            return;
        }

        DB::table('backup_settings')
            ->whereRaw('LOWER(notification_email) = ?', [strtolower(SuperAdminIdentity::localEmail())])
            ->update([
                'notification_email' => $real,
                'updated_at' => now(),
            ]);
    }
};
