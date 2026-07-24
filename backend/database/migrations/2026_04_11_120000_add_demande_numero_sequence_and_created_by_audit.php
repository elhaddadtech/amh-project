<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('demande_numero_sequences', function (Blueprint $table) {
            $table->unsignedSmallInteger('annee')->primary();
            $table->unsignedInteger('last_num')->default(0);
            $table->timestamps();
        });

        $maxByYear = [];
        foreach (DB::table('demandes')->pluck('numero_demande') as $nd) {
            if (preg_match('/^(\d+)\/(\d{4})$/', (string) $nd, $m)) {
                $seq = (int) $m[1];
                $y = (int) $m[2];
                $maxByYear[$y] = max($maxByYear[$y] ?? 0, $seq);
            }
        }
        $now = now();
        foreach ($maxByYear as $y => $max) {
            DB::table('demande_numero_sequences')->insert([
                'annee' => $y,
                'last_num' => $max,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        Schema::table('chronotachygraphes', function (Blueprint $table) {
            $table->foreignId('created_by')->nullable()->after('date_dernier_controle')->constrained('users')->nullOnDelete();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('created_by')->nullable()->after('active')->constrained('users')->nullOnDelete();
        });

        Schema::table('materiels_controle', function (Blueprint $table) {
            $table->foreignId('created_by')->nullable()->after('actif')->constrained('users')->nullOnDelete();
        });

        Schema::table('causes_rejet', function (Blueprint $table) {
            $table->foreignId('created_by')->nullable()->after('actif')->constrained('users')->nullOnDelete();
        });

        Schema::table('workflow_configs', function (Blueprint $table) {
            $table->foreignId('created_by')->nullable()->after('delai_heures')->constrained('users')->nullOnDelete();
        });

        Schema::table('interventions', function (Blueprint $table) {
            $table->foreignId('created_by')->nullable()->after('technicien_id')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('interventions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('created_by');
        });
        Schema::table('workflow_configs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('created_by');
        });
        Schema::table('causes_rejet', function (Blueprint $table) {
            $table->dropConstrainedForeignId('created_by');
        });
        Schema::table('materiels_controle', function (Blueprint $table) {
            $table->dropConstrainedForeignId('created_by');
        });
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('created_by');
        });
        Schema::table('chronotachygraphes', function (Blueprint $table) {
            $table->dropConstrainedForeignId('created_by');
        });
        Schema::dropIfExists('demande_numero_sequences');
    }
};
