<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public const KEY_REVERIFICATION_FICHE_TERRAIN = 'reverification_fiche_terrain_required';

    public function up(): void
    {
        Schema::create('app_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 100)->unique();
            $table->json('value')->nullable();
            $table->timestamps();
        });

        DB::table('app_settings')->insert([
            'key' => self::KEY_REVERIFICATION_FICHE_TERRAIN,
            'value' => json_encode(true),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if (Schema::hasColumn('demandes', 'reverification_fiche_terrain')) {
            Schema::table('demandes', function (Blueprint $table) {
                $table->dropColumn('reverification_fiche_terrain');
            });
        }
    }

    public function down(): void
    {
        Schema::table('demandes', function (Blueprint $table) {
            $table->boolean('reverification_fiche_terrain')->default(true)->after('wizard_metadata');
        });

        Schema::dropIfExists('app_settings');
    }
};
