<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('demande_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('demande_id')->constrained('demandes')->cascadeOnDelete();
            $table->foreignId('expediteur_id')->constrained('users');
            $table->json('destinataire_ids');
            /** Liste des utilisateurs ayant marqué ce message comme lu (null = traité comme [] côté appli). */
            $table->json('read_by_user_ids')->nullable();
            $table->text('message');
            $table->timestamp('created_at')->useCurrent();

            $table->index('demande_id');
            $table->index('expediteur_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('demande_messages');
    }
};
