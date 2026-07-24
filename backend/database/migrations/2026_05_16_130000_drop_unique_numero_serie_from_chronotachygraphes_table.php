<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasIndex('chronotachygraphes', ['numero_serie'], 'unique')) {
            Schema::table('chronotachygraphes', function (Blueprint $table) {
                $table->dropUnique(['numero_serie']);
            });
        }

        if (! Schema::hasIndex('chronotachygraphes', ['numero_serie'])) {
            Schema::table('chronotachygraphes', function (Blueprint $table) {
                $table->index('numero_serie');
            });
        }
    }

    /**
     * Rétablit l’unicité — échouera si des doublons de numéro de série existent.
     */
    public function down(): void
    {
        if (Schema::hasIndex('chronotachygraphes', ['numero_serie']) && ! Schema::hasIndex('chronotachygraphes', ['numero_serie'], 'unique')) {
            Schema::table('chronotachygraphes', function (Blueprint $table) {
                $table->dropIndex(['numero_serie']);
            });
        }

        if (! Schema::hasIndex('chronotachygraphes', ['numero_serie'], 'unique')) {
            Schema::table('chronotachygraphes', function (Blueprint $table) {
                $table->unique('numero_serie');
            });
        }
    }
};
