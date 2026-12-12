<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('questions_controle', function (Blueprint $table) {
            $table->string('type', 10)->default('refus')->after('categorie');
        });
    }

    public function down(): void
    {
        Schema::table('questions_controle', function (Blueprint $table) {
            $table->dropColumn('type');
        });
    }
};
