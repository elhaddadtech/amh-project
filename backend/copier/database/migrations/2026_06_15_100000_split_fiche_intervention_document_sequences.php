<?php

use App\Services\DocumentNumeroSequenceService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasTable('document_numero_sequences')) {
            return;
        }

        $years = DB::table('document_numero_sequences')
            ->select('annee')
            ->distinct()
            ->pluck('annee')
            ->map(fn ($y) => (int) $y)
            ->filter(fn ($y) => $y >= 2000)
            ->unique()
            ->values();

        if ($years->isEmpty()) {
            $years = collect([(int) now()->format('Y')]);
        }

        $now = now();

        foreach ($years as $year) {
            $initial = config("document_sequences.initial_last_num.{$year}", []);
            if (! is_array($initial)) {
                $initial = [];
            }

            $legacyRv = (int) (DB::table('document_numero_sequences')
                ->where('document_type', 'rapport_verification')
                ->where('annee', $year)
                ->where('prestation_bucket', DocumentNumeroSequenceService::BUCKET_GLOBAL)
                ->value('last_num') ?? 0);

            $vaiFloor = (int) ($initial['fiche_intervention_vai'] ?? $initial['rapport_verification'] ?? 0);
            $vpFloor = (int) ($initial['fiche_intervention_vp'] ?? $legacyRv ?? 0);

            foreach ([
                DocumentNumeroSequenceService::TYPE_FICHE_INTERVENTION_VAI => $vaiFloor,
                DocumentNumeroSequenceService::TYPE_FICHE_INTERVENTION_VP => $vpFloor,
            ] as $type => $floor) {
                $dbMax = DocumentNumeroSequenceService::maxFromExistingDemandes(
                    $type,
                    $year,
                    DocumentNumeroSequenceService::BUCKET_GLOBAL,
                );

                DB::table('document_numero_sequences')->updateOrInsert(
                    [
                        'document_type' => $type,
                        'annee' => $year,
                        'prestation_bucket' => DocumentNumeroSequenceService::BUCKET_GLOBAL,
                    ],
                    [
                        'last_num' => max($floor, $dbMax),
                        'updated_at' => $now,
                        'created_at' => $now,
                    ],
                );
            }
        }

        DB::table('document_numero_sequences')
            ->whereIn('document_type', ['rapport_verification', 'certificat_provisoire'])
            ->delete();
    }

    public function down(): void
    {
        // Pas de retour arrière automatique (types obsolètes).
    }
};
