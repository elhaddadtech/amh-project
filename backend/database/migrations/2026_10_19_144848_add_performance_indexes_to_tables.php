<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->index('nom', 'idx_clients_nom');
            $table->index('telephone', 'idx_clients_telephone');
        });

        Schema::table('interventions', function (Blueprint $table) {
            $table->index('type_intervention', 'idx_interventions_type');
        });

        Schema::table('reponses_questions', function (Blueprint $table) {
            $table->index(['intervention_id', 'question_id'], 'idx_reponses_iv_question');
        });

        Schema::table('validations', function (Blueprint $table) {
            $table->index(['demande_id', 'type_validation'], 'idx_validations_demande_type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->dropIndex('idx_clients_nom');
            $table->dropIndex('idx_clients_telephone');
        });

        Schema::table('interventions', function (Blueprint $table) {
            $table->dropIndex('idx_interventions_type');
        });

        Schema::table('reponses_questions', function (Blueprint $table) {
            $table->dropIndex('idx_reponses_iv_question');
        });

        Schema::table('validations', function (Blueprint $table) {
            $table->dropIndex('idx_validations_demande_type');
        });
    }
};
