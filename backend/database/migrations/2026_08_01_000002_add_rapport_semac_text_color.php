<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const DEFAULT_COLOR = '#00843D';

    public function up(): void
    {
        if (! Schema::hasTable('centre_configurations')) {
            return;
        }

        if (! Schema::hasColumn('centre_configurations', 'rapport_verification_semac_text_color')) {
            Schema::table('centre_configurations', function (Blueprint $table): void {
                $table->string('rapport_verification_semac_text_color', 20)->nullable()->default(self::DEFAULT_COLOR);
            });
        }

        DB::table('centre_configurations')
            ->select(['id', 'rapport_verification_semac_text_color'])
            ->orderBy('id')
            ->get()
            ->each(function (object $row): void {
                $color = is_string($row->rapport_verification_semac_text_color) ? trim($row->rapport_verification_semac_text_color) : '';
                if (preg_match('/^#[0-9A-Fa-f]{6}$/', $color) === 1) {
                    return;
                }

                DB::table('centre_configurations')
                    ->where('id', $row->id)
                    ->update([
                        'rapport_verification_semac_text_color' => self::DEFAULT_COLOR,
                        'updated_at' => now(),
                    ]);
            });
    }

    public function down(): void
    {
        if (! Schema::hasTable('centre_configurations') || ! Schema::hasColumn('centre_configurations', 'rapport_verification_semac_text_color')) {
            return;
        }

        Schema::table('centre_configurations', function (Blueprint $table): void {
            $table->dropColumn('rapport_verification_semac_text_color');
        });
    }
};
