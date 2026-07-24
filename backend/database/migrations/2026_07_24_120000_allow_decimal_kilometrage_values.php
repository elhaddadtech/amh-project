<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vehicules', function (Blueprint $table) {
            $table->decimal('kilometrage_actuel', 12, 2)->nullable()->change();
        });

        Schema::table('controle_disque', function (Blueprint $table) {
            $table->decimal('kilometrage_avant', 12, 2)->nullable()->change();
            $table->decimal('kilometrage_apres', 12, 2)->nullable()->change();
            $table->decimal('distance_parcourue', 12, 2)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('vehicules', function (Blueprint $table) {
            $table->integer('kilometrage_actuel')->nullable()->change();
        });

        Schema::table('controle_disque', function (Blueprint $table) {
            $table->integer('kilometrage_avant')->nullable()->change();
            $table->integer('kilometrage_apres')->nullable()->change();
            $table->integer('distance_parcourue')->nullable()->change();
        });
    }
};
