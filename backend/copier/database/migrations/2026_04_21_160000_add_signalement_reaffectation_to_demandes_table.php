<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('demandes', function (Blueprint $table) {
            $table->timestamp('signalement_reaffectation_at')->nullable()->after('assigned_to');
            $table->foreignId('signalement_reaffectation_par')->nullable()->after('signalement_reaffectation_at')->constrained('users')->nullOnDelete();
            $table->text('signalement_reaffectation_motif')->nullable()->after('signalement_reaffectation_par');
        });
    }

    public function down(): void
    {
        Schema::table('demandes', function (Blueprint $table) {
            $table->dropForeign(['signalement_reaffectation_par']);
            $table->dropColumn([
                'signalement_reaffectation_at',
                'signalement_reaffectation_par',
                'signalement_reaffectation_motif',
            ]);
        });
    }
};
