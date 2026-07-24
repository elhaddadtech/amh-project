<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('conversations', function (Blueprint $table) {
            $table->boolean('is_demande_default')->default(false)->after('is_group');
        });

        Schema::create('broadcast_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('expediteur_id')->constrained('users');
            $table->string('sujet', 255);
            $table->text('message');
            $table->boolean('is_sent')->default(false);
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('broadcast_message_recipients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('broadcast_message_id')->constrained('broadcast_messages')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('read_at')->nullable();
            $table->unique(['broadcast_message_id', 'user_id']);
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('broadcast_message_recipients');
        Schema::dropIfExists('broadcast_messages');

        Schema::table('conversations', function (Blueprint $table) {
            $table->dropColumn('is_demande_default');
        });
    }
};
