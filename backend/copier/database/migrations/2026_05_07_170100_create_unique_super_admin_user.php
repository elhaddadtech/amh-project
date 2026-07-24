<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

return new class extends Migration {
    private const SUPER_ADMIN_EMAIL = 'a.elhaddad@uca.ac.ma';
    private const SUPER_ADMIN_PASSWORD = 'CenterAMH';
    private const SUPER_ADMIN_NAME = 'Super Admin';

    public function up(): void
    {
        $userId = DB::table('users')
            ->whereRaw('LOWER(email) = ?', [strtolower(self::SUPER_ADMIN_EMAIL)])
            ->value('id');

        $payload = [
            'nom' => self::SUPER_ADMIN_NAME,
            'email' => self::SUPER_ADMIN_EMAIL,
            'password' => Hash::make(self::SUPER_ADMIN_PASSWORD),
            'role' => 'super_admin',
            'active' => true,
            'updated_at' => now(),
        ];

        if ($userId) {
            DB::table('users')->where('id', $userId)->update($payload);
            DB::table('users')
                ->where('id', '!=', $userId)
                ->where('role', 'super_admin')
                ->update(['role' => 'admin', 'updated_at' => now()]);

            return;
        }

        DB::table('users')->insert([
            ...$payload,
            'created_at' => now(),
        ]);

        DB::table('users')
            ->whereRaw('LOWER(email) != ?', [strtolower(self::SUPER_ADMIN_EMAIL)])
            ->where('role', 'super_admin')
            ->update(['role' => 'admin', 'updated_at' => now()]);
    }

    public function down(): void
    {
        DB::table('users')
            ->whereRaw('LOWER(email) = ?', [strtolower(self::SUPER_ADMIN_EMAIL)])
            ->update([
                'role' => 'admin',
                'updated_at' => now(),
            ]);
    }
};
