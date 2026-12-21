<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('backup_settings', function (Blueprint $table) {
            $table->unsignedSmallInteger('auto_db_backup_retention_days')->default(30)->after('auto_db_backup_path');
            $table->boolean('auto_db_backup_compress')->default(false)->after('auto_db_backup_retention_days');
        });
    }

    public function down(): void
    {
        Schema::table('backup_settings', function (Blueprint $table) {
            $table->dropColumn(['auto_db_backup_retention_days', 'auto_db_backup_compress']);
        });
    }
};
