<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TARGET_TEXT = "MCI/CA AL AI 15/2025\nNM ISO/CEI 17020";

    public function up(): void
    {
        if (! Schema::hasTable('centre_configurations') || ! Schema::hasColumn('centre_configurations', 'rapport_verification_semac_text')) {
            return;
        }

        DB::table('centre_configurations')
            ->select(['id', 'rapport_verification_semac_text'])
            ->orderBy('id')
            ->get()
            ->each(function (object $row): void {
                $current = is_string($row->rapport_verification_semac_text) ? $row->rapport_verification_semac_text : null;
                $normalized = $this->normalize($current);
                if ($normalized === $current) {
                    return;
                }

                DB::table('centre_configurations')
                    ->where('id', $row->id)
                    ->update([
                        'rapport_verification_semac_text' => $normalized,
                        'updated_at' => now(),
                    ]);
            });
    }

    public function down(): void
    {
        if (! Schema::hasTable('centre_configurations') || ! Schema::hasColumn('centre_configurations', 'rapport_verification_semac_text')) {
            return;
        }

        DB::table('centre_configurations')
            ->where('rapport_verification_semac_text', self::TARGET_TEXT)
            ->update([
                'rapport_verification_semac_text' => 'AI 15/2025',
                'updated_at' => now(),
            ]);
    }

    private function normalize(?string $value): string
    {
        $text = trim(str_replace(["\r\n", "\r"], "\n", (string) $value));
        if ($text === '' || $text === 'AI 15/2025') {
            return self::TARGET_TEXT;
        }

        $singleLine = preg_replace('/\s+/', ' ', $text) ?: $text;
        if (strcasecmp($singleLine, 'MCI/CA AL AI 15/2025 NM ISO/CEI 17020') === 0) {
            return self::TARGET_TEXT;
        }

        return $text;
    }
};
