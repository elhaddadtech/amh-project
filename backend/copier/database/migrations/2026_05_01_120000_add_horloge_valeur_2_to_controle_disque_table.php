<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('controle_disque', function (Blueprint $table) {
            $table->decimal('horloge_valeur_2', 10, 2)->nullable()->after('horloge_valeur');
        });
    }

    public function down(): void
    {
        Schema::table('controle_disque', function (Blueprint $table) {
            $table->dropColumn('horloge_valeur_2');
        });
    }
};
