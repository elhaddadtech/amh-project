<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasIndex('vehicules', ['immatriculation'], 'unique')) {
            Schema::table('vehicules', function (Blueprint $table) {
                $table->dropUnique(['immatriculation']);
            });
        }

        if (! Schema::hasIndex('vehicules', ['immatriculation'])) {
            Schema::table('vehicules', function (Blueprint $table) {
                $table->index('immatriculation');
            });
        }
    }

    /**
     * Rétablit l’unicité — échouera si des doublons d’immatriculation existent.
     */
    public function down(): void
    {
        if (Schema::hasIndex('vehicules', ['immatriculation']) && ! Schema::hasIndex('vehicules', ['immatriculation'], 'unique')) {
            Schema::table('vehicules', function (Blueprint $table) {
                $table->dropIndex(['immatriculation']);
            });
        }

        if (! Schema::hasIndex('vehicules', ['immatriculation'], 'unique')) {
            Schema::table('vehicules', function (Blueprint $table) {
                $table->unique('immatriculation');
            });
        }
    }
};
