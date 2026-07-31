<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('centre_configurations', function (Blueprint $table) {
            $table->boolean('rapport_verification_semac_enabled')->default(false);
            $table->string('rapport_verification_semac_text', 120)->nullable()->default('AI 15/2025');
        });
    }

    public function down(): void
    {
        Schema::table('centre_configurations', function (Blueprint $table) {
            $table->dropColumn(['rapport_verification_semac_enabled', 'rapport_verification_semac_text']);
        });
    }
};
