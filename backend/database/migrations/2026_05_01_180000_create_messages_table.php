<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('demande_id')->constrained('demandes')->cascadeOnDelete();
            $table->foreignId('expediteur_id')->constrained('users');
            $table->foreignId('destinataire_id')->constrained('users');
            $table->enum('type', ['info', 'correction', 'refus', 'question', 'reponse'])->default('info');
            $table->string('sujet', 255)->nullable();
            $table->text('contenu');
            $table->boolean('est_lu')->default(false);
            $table->timestamp('lu_le')->nullable();
            $table->boolean('est_archive')->default(false);
            $table->timestamp('created_at')->useCurrent();

            $table->index(['destinataire_id', 'est_lu']);
            $table->index('demande_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('messages');
    }
};
