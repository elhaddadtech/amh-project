<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasIndex('vehicules', ['numero_chassis'], 'unique')) {
            Schema::table('vehicules', function (Blueprint $table) {
                $table->dropUnique(['numero_chassis']);
            });
        }

        if (! Schema::hasIndex('vehicules', ['numero_chassis'])) {
            Schema::table('vehicules', function (Blueprint $table) {
                $table->index('numero_chassis');
            });
        }
    }

    /**
     * Rétablit l’unicité — échouera si des doublons de numéro de châssis existent.
     */
    public function down(): void
    {
        if (Schema::hasIndex('vehicules', ['numero_chassis']) && ! Schema::hasIndex('vehicules', ['numero_chassis'], 'unique')) {
            Schema::table('vehicules', function (Blueprint $table) {
                $table->dropIndex(['numero_chassis']);
            });
        }

        if (! Schema::hasIndex('vehicules', ['numero_chassis'], 'unique')) {
            Schema::table('vehicules', function (Blueprint $table) {
                $table->unique('numero_chassis');
            });
        }
    }
};
