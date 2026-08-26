<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('essais_lwk_historiques', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('demande_id')->index();
            $table->unsignedBigInteger('intervention_id')->index();
            $table->unsignedInteger('tentative')->default(1);
            $table->json('anciennes')->nullable();
            $table->json('nouvelles')->nullable();
            $table->unsignedBigInteger('modifie_par')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('essais_lwk_historiques');
    }
};
