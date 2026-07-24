<?php

use App\Services\DocumentNumeroSequenceService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('document_numero_sequences', function (Blueprint $table) {
            $table->id();
            $table->string('document_type', 40);
            $table->unsignedSmallInteger('annee');
            $table->string('prestation_bucket', 40)->default('_');
            $table->unsignedInteger('last_num')->default(0);
            $table->timestamps();

            $table->unique(['document_type', 'annee', 'prestation_bucket'], 'document_numero_sequences_unique');
        });

        $year = 2026;
        $initial = config('document_sequences.initial_last_num.'.$year, []);
        $now = now();

        $rows = [
            [
                'type' => DocumentNumeroSequenceService::TYPE_ORDRE_SERVICE,
                'floor' => (int) ($initial['ordre_service'] ?? 0),
            ],
            [
                'type' => DocumentNumeroSequenceService::TYPE_RAPPORT_VERIFICATION,
                'floor' => (int) ($initial['rapport_verification'] ?? 0),
            ],
            [
                'type' => DocumentNumeroSequenceService::TYPE_CERTIFICAT_VP,
                'floor' => (int) ($initial['certificat_vp'] ?? 0),
            ],
            [
                'type' => DocumentNumeroSequenceService::TYPE_CERTIFICAT_INSTALLATION,
                'floor' => (int) ($initial['certificat_installation'] ?? 0),
            ],
        ];

        foreach ($rows as $row) {
            $dbMax = DocumentNumeroSequenceService::maxFromExistingDemandes($row['type'], $year);
            DB::table('document_numero_sequences')->insert([
                'document_type' => $row['type'],
                'annee' => $year,
                'prestation_bucket' => DocumentNumeroSequenceService::BUCKET_GLOBAL,
                'last_num' => max($row['floor'], $dbMax),
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('document_numero_sequences');
    }
};
