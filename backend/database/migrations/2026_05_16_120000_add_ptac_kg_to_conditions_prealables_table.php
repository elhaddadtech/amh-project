<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('conditions_prealables', function (Blueprint $table) {
            $table->decimal('ptac_kg', 10, 2)->nullable()->after('pression_ard');
        });
    }

    public function down(): void
    {
        Schema::table('conditions_prealables', function (Blueprint $table) {
            $table->dropColumn('ptac_kg');
        });
    }
};
