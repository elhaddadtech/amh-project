<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('license_keys', function (Blueprint $table) {
            $table->unsignedInteger('license_days')->nullable()->after('deactivated_at');
            $table->timestamp('expires_at')->nullable()->after('license_days');
        });
    }

    public function down(): void
    {
        Schema::table('license_keys', function (Blueprint $table) {
            $table->dropColumn(['license_days', 'expires_at']);
        });
    }
};
