<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('backup_settings', function (Blueprint $table) {
            $table->string('schedule_frequency', 30)->default('daily')->after('daily_time');
            $table->string('schedule_cron', 100)->nullable()->after('schedule_frequency');
        });
    }

    public function down(): void
    {
        Schema::table('backup_settings', function (Blueprint $table) {
            $table->dropColumn(['schedule_frequency', 'schedule_cron']);
        });
    }
};