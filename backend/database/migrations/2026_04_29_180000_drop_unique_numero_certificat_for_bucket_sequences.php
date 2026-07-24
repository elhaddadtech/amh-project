<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Les numéros CERT sont désormais séquencés par type de prestation : le même libellé
 * « CERT- 0001 /2026 » peut exister pour VP et pour VAI ; l’unicité globale n’est plus applicable.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('demandes', function (Blueprint $table) {
            try {
                $table->dropUnique('demandes_numero_certificat_unique');
            } catch (\Throwable) {
                // Index déjà absent ou nom différent selon environnement.
            }
        });
    }

    public function down(): void
    {
        Schema::table('demandes', function (Blueprint $table) {
            // Ne rétablit pas l’unique si des doublons ont été créés entre temps.
            try {
                $table->unique('numero_certificat', 'demandes_numero_certificat_unique');
            } catch (\Throwable) {
                //
            }
        });
    }
};
