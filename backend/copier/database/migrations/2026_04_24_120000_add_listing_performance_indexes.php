<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('demandes', function (Blueprint $table) {
            if (! Schema::hasIndex('demandes', 'demandes_assigned_to_statut_index')) {
                $table->index(['assigned_to', 'statut'], 'demandes_assigned_to_statut_index');
            }
            if (! Schema::hasIndex('demandes', 'demandes_signalement_statut_index')) {
                $table->index(['signalement_reaffectation_at', 'statut'], 'demandes_signalement_statut_index');
            }
        });

        Schema::table('interventions', function (Blueprint $table) {
            if (! Schema::hasIndex('interventions', 'interventions_technicien_id_index')) {
                $table->index('technicien_id', 'interventions_technicien_id_index');
            }
        });
    }

    public function down(): void
    {
        Schema::table('demandes', function (Blueprint $table) {
            if (Schema::hasIndex('demandes', 'demandes_assigned_to_statut_index')) {
                $table->dropIndex('demandes_assigned_to_statut_index');
            }
            if (Schema::hasIndex('demandes', 'demandes_signalement_statut_index')) {
                $table->dropIndex('demandes_signalement_statut_index');
            }
        });

        Schema::table('interventions', function (Blueprint $table) {
            if (Schema::hasIndex('interventions', 'interventions_technicien_id_index')) {
                $table->dropIndex('interventions_technicien_id_index');
            }
        });
    }
};
