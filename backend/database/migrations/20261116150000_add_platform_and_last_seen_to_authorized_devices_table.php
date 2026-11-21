<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('authorized_devices', function (Blueprint $table) {
            $table->string('platform', 32)->nullable()->after('device_name');
            $table->timestamp('last_seen_at')->nullable()->after('ip_address');
        });
    }

    public function down(): void
    {
        Schema::table('authorized_devices', function (Blueprint $table) {
            $table->dropColumn(['platform', 'last_seen_at']);
        });
    }
};
