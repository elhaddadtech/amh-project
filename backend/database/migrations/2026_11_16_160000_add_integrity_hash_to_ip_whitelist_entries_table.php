<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('ip_whitelist_entries')) {
            return;
        }

        if (! Schema::hasColumn('ip_whitelist_entries', 'integrity_hash')) {
            Schema::table('ip_whitelist_entries', function (Blueprint $table) {
                $table->string('integrity_hash', 64)->nullable()->after('is_active');
            });
        }

        // Les entrées existantes (ajoutées via l'UI avant cette migration) reçoivent un hash valide.
        \Illuminate\Support\Facades\DB::table('ip_whitelist_entries')
            ->whereNull('integrity_hash')
            ->get()
            ->each(function ($entry) {
                \Illuminate\Support\Facades\DB::table('ip_whitelist_entries')
                    ->where('id', $entry->id)
                    ->update([
                        'integrity_hash' => \App\Models\IpWhitelistEntry::generateHash($entry->ip_address),
                    ]);
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('ip_whitelist_entries', 'integrity_hash')) {
            Schema::table('ip_whitelist_entries', function (Blueprint $table) {
                $table->dropColumn('integrity_hash');
            });
        }
    }
};
