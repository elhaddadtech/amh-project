<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('chrono_marques', function (Blueprint $table) {
            $table->id();
            $table->string('libelle', 80)->unique();
            $table->unsignedSmallInteger('ordre')->default(0);
            $table->timestamps();
        });

        Schema::create('chrono_marque_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('chrono_marque_id')->constrained('chrono_marques')->cascadeOnDelete();
            $table->enum('option_type', ['type_modele', 'numero_homologation']);
            $table->string('libelle', 120);
            $table->unsignedSmallInteger('ordre')->default(0);
            $table->timestamps();
            $table->unique(['chrono_marque_id', 'option_type', 'libelle'], 'chrono_marque_options_unique');
            $table->index(['chrono_marque_id', 'option_type']);
        });

        Schema::create('chrono_v_max_options', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('valeur')->unique();
            $table->unsignedSmallInteger('ordre')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chrono_v_max_options');
        Schema::dropIfExists('chrono_marque_options');
        Schema::dropIfExists('chrono_marques');
    }
};
