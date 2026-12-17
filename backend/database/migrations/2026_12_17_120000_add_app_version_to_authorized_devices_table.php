<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('authorized_devices', function (Blueprint $table) {
            if (! Schema::hasColumn('authorized_devices', 'app_version')) {
                $table->string('app_version', 32)->nullable()->after('platform');
            }
        });
    }

    public function down(): void
    {
        Schema::table('authorized_devices', function (Blueprint $table) {
            if (Schema::hasColumn('authorized_devices', 'app_version')) {
                $table->dropColumn('app_version');
            }
        });
    }
};