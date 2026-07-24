<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('demandes', function (Blueprint $table) {
            if (! Schema::hasColumn('demandes', 'numero_fiche_intervention')) {
                $table->string('numero_fiche_intervention', 50)->nullable()->after('numero_rapport_verification');
            }
        });

        if (Schema::hasColumn('demandes', 'numero_rapport_verification') && Schema::hasColumn('demandes', 'numero_fiche_intervention')) {
            DB::table('demandes')
                ->whereNull('numero_fiche_intervention')
                ->whereNotNull('numero_rapport_verification')
                ->update([
                    'numero_fiche_intervention' => DB::raw('numero_rapport_verification'),
                    'numero_rapport_verification' => null,
                ]);
        }

        if (Schema::hasTable('document_numero_sequences')) {
            $year = (int) now()->format('Y');
            $initial = config("document_sequences.initial_last_num.{$year}", []);
            $now = now();

            if (is_array($initial) && array_key_exists('rapport_verification', $initial)) {
                DB::table('document_numero_sequences')->updateOrInsert(
                    [
                        'document_type' => 'rapport_verification',
                        'annee' => $year,
                        'prestation_bucket' => '_',
                    ],
                    [
                        'last_num' => (int) $initial['rapport_verification'],
                        'updated_at' => $now,
                        'created_at' => $now,
                    ],
                );
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('demandes', 'numero_fiche_intervention') && Schema::hasColumn('demandes', 'numero_rapport_verification')) {
            DB::table('demandes')
                ->whereNull('numero_rapport_verification')
                ->whereNotNull('numero_fiche_intervention')
                ->update([
                    'numero_rapport_verification' => DB::raw('numero_fiche_intervention'),
                ]);
        }

        Schema::table('demandes', function (Blueprint $table) {
            if (Schema::hasColumn('demandes', 'numero_fiche_intervention')) {
                $table->dropColumn('numero_fiche_intervention');
            }
        });
    }
};
