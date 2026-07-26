<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('centre_assets', function (Blueprint $table) {
            $table->id();
            $table->string('asset_key')->unique();
            $table->string('title');
            $table->text('description')->nullable();
            $table->text('display_context')->nullable();
            $table->string('file_path')->nullable();
            $table->string('original_filename')->nullable();
            $table->string('mime_type')->nullable();
            $table->unsignedBigInteger('size_bytes')->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        $now = now();
        DB::table('centre_assets')->insert([
            [
                'asset_key' => 'app_logo',
                'title' => 'Logo application et documents',
                'description' => 'Logo principal utilise dans login, menu, ordre de service, fiches et rapports.',
                'display_context' => 'Page login, barre de navigation, ordre de service, rapport de verification, rapport demande rejetee, fiches installation/VP/VAI.',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'asset_key' => 'certificate_installation_logo',
                'title' => 'Logo certificat installation',
                'description' => "Logo grand format affiche dans le certificat d'installation.",
                'display_context' => "Certificat d'installation du chronotachygraphe, aperçu, PDF et impression.",
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'asset_key' => 'certificate_vp_logo',
                'title' => 'Logo certificat VP',
                'description' => 'Logo avec sous-titre verification periodique des chronotachygraphe.',
                'display_context' => 'Certificat de verification periodique, aperçu, PDF et impression.',
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('centre_assets');
    }
};
