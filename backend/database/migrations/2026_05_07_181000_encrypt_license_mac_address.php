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
            $table->dropUnique('license_keys_mac_address_unique');
            $table->text('mac_address')->change();
        });

        $rows = DB::table('license_keys')->select(['id', 'mac_address'])->get();
        foreach ($rows as $row) {
            $value = trim((string) ($row->mac_address ?? ''));
            if ($value === '') {
                continue;
            }
            try {
                Crypt::decryptString($value);
                continue;
            } catch (\Throwable) {
                // Plain text; encrypt below.
            }

            DB::table('license_keys')
                ->where('id', $row->id)
                ->update(['mac_address' => Crypt::encryptString($value)]);
        }
    }

    public function down(): void
    {
        // Intentionally left as-is: do not restore MAC in clear text.
    }
};
