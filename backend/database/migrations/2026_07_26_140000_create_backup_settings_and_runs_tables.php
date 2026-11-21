<?php

use App\Support\SuperAdminIdentity;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('backup_settings', function (Blueprint $table) {
            $table->id();
            $table->boolean('enabled')->default(false);
            $table->string('daily_time', 5)->default('02:00');
            $table->unsignedSmallInteger('retention_days')->default(30);
            $table->string('filename_prefix')->default('amh-backup');
            $table->string('local_path')->nullable();
            $table->boolean('local_enabled')->default(true);
            $table->boolean('drive_enabled')->default(false);
            $table->string('drive_account_email')->nullable();
            $table->string('drive_folder_id')->nullable();
            $table->string('drive_auth_type')->default('service_account');
            $table->string('drive_service_account_path')->nullable();
            $table->text('google_client_id')->nullable();
            $table->text('google_client_secret')->nullable();
            $table->text('google_refresh_token')->nullable();
            $table->string('notification_email')->nullable();
            $table->boolean('include_public_storage')->default(true);
            $table->boolean('include_private_storage')->default(true);
            $table->boolean('include_public_symlink')->default(false);
            $table->timestamps();
        });

        Schema::create('backup_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('backup_setting_id')->nullable()->constrained('backup_settings')->nullOnDelete();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('trigger')->default('manual');
            $table->string('status')->default('running');
            $table->json('target_disks')->nullable();
            $table->string('filename')->nullable();
            $table->unsignedBigInteger('size_bytes')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->unsignedInteger('duration_seconds')->nullable();
            $table->text('message')->nullable();
            $table->longText('output')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
        });

        DB::table('backup_settings')->insert([
            'id' => 1,
            'enabled' => false,
            'daily_time' => '02:00',
            'retention_days' => 30,
            'filename_prefix' => 'amh-backup',
            'local_enabled' => true,
            'drive_enabled' => false,
            'drive_auth_type' => 'service_account',
            'notification_email' => SuperAdminIdentity::localEmail(),
            'include_public_storage' => true,
            'include_private_storage' => true,
            'include_public_symlink' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('backup_runs');
        Schema::dropIfExists('backup_settings');
    }
};
