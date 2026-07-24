<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('conditions_prealables', function (Blueprint $table) {
            $table->json('usure_pneus')->nullable()->after('usure_ard');
        });
    }

    public function down(): void
    {
        Schema::table('conditions_prealables', function (Blueprint $table) {
            $table->dropColumn('usure_pneus');
        });
    }
};
