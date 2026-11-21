<?php

use App\Support\SuperAdminIdentity;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Remplace l'adresse réelle du super admin par une adresse technique :
     * la vraie adresse reste uniquement dans la configuration locale (.env).
     */
    public function up(): void
    {
        if (! Schema::hasTable('users')) {
            return;
        }

        $alias = SuperAdminIdentity::localEmail();

        // On cible le rôle, pas l'ancienne adresse : aucune adresse réelle
        // n'est réécrite dans le code, et la migration fonctionne même si
        // SUPER_ADMIN_EMAIL n'est pas (encore) renseigné.
        DB::table('users')
            ->where('role', 'super_admin')
            ->where('email', '!=', $alias)
            ->update([
                'email' => $alias,
                'updated_at' => now(),
            ]);
    }

    public function down(): void
    {
        $real = SuperAdminIdentity::email();

        // Retour possible uniquement si la vraie adresse est configurée :
        // on ne la réinjecte jamais en dur depuis le code.
        if ($real === null || ! Schema::hasTable('users')) {
            return;
        }

        DB::table('users')
            ->where('role', 'super_admin')
            ->update([
                'email' => $real,
                'updated_at' => now(),
            ]);
    }
};
