<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('license_keys', function (Blueprint $table) {
            $table->text('serial')->nullable()->after('mac_address');
            $table->boolean('is_activated')->default(false)->after('serial');
            $table->timestamp('activated_at')->nullable()->after('is_activated');
            $table->timestamp('deactivated_at')->nullable()->after('activated_at');
        });

        $rows = DB::table('license_keys')->select(['id', 'mac_address'])->get();
        foreach ($rows as $row) {
            $mac = trim((string) ($row->mac_address ?? ''));
            if ($mac === '') {
                continue;
            }
            try {
                $mac = Crypt::decryptString($mac);
            } catch (\Throwable) {
                // already plain text or undecryptable
            }
            $mac = strtoupper(trim($mac));
            if ($mac === '') {
                continue;
            }

            $serial = \App\Support\LicenseSerial::generate($mac);
            DB::table('license_keys')
                ->where('id', $row->id)
                ->update([
                    'serial' => Crypt::encryptString($serial),
                    'is_activated' => true,
                    'activated_at' => DB::raw('COALESCE(updated_at, created_at, NOW())'),
                ]);
        }
    }

    public function down(): void
    {
        Schema::table('license_keys', function (Blueprint $table) {
            $table->dropColumn(['serial', 'is_activated', 'activated_at', 'deactivated_at']);
        });
    }
};
