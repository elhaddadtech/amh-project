<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('chrono_marques', function (Blueprint $table) {
            $table->boolean('actif')->default(true)->after('ordre');
        });
        Schema::table('chrono_marque_options', function (Blueprint $table) {
            $table->boolean('actif')->default(true)->after('ordre');
        });
        Schema::table('chrono_v_max_options', function (Blueprint $table) {
            $table->boolean('actif')->default(true)->after('ordre');
        });
    }

    public function down(): void
    {
        Schema::table('chrono_marques', function (Blueprint $table) {
            $table->dropColumn('actif');
        });
        Schema::table('chrono_marque_options', function (Blueprint $table) {
            $table->dropColumn('actif');
        });
        Schema::table('chrono_v_max_options', function (Blueprint $table) {
            $table->dropColumn('actif');
        });
    }
};
