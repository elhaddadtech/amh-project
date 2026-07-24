<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Nettoyage préventif: en cas de doublons existants, on conserve la plus petite demande_id.
        $duplicates = DB::table('demandes')
            ->select('numero_certificat')
            ->whereNotNull('numero_certificat')
            ->groupBy('numero_certificat')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('numero_certificat');

        foreach ($duplicates as $numero) {
            $idsToKeep = DB::table('demandes')
                ->where('numero_certificat', $numero)
                ->orderBy('id')
                ->limit(1)
                ->pluck('id');

            $keepId = $idsToKeep->first();
            if (! $keepId) {
                continue;
            }

            DB::table('demandes')
                ->where('numero_certificat', $numero)
                ->where('id', '!=', $keepId)
                ->update(['numero_certificat' => null]);
        }

        Schema::table('demandes', function (Blueprint $table) {
            $table->unique('numero_certificat', 'demandes_numero_certificat_unique');
        });
    }

    public function down(): void
    {
        Schema::table('demandes', function (Blueprint $table) {
            $table->dropUnique('demandes_numero_certificat_unique');
        });
    }
};

