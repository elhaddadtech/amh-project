<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('photos_documents', function (Blueprint $table) {
            $table->foreignId('client_id')
                ->nullable()
                ->after('id')
                ->constrained('clients')
                ->cascadeOnDelete();
        });

        DB::table('photos_documents')
            ->select(['id', 'demande_id'])
            ->orderBy('id')
            ->chunkById(200, function ($rows): void {
                foreach ($rows as $row) {
                    $clientId = DB::table('demandes')->where('id', $row->demande_id)->value('client_id');
                    if ($clientId) {
                        DB::table('photos_documents')->where('id', $row->id)->update(['client_id' => $clientId]);
                    }
                }
            });

        Schema::table('photos_documents', function (Blueprint $table) {
            $table->dropForeign(['demande_id']);
        });

        Schema::table('photos_documents', function (Blueprint $table) {
            $table->unsignedBigInteger('demande_id')->nullable()->change();
        });

        Schema::table('photos_documents', function (Blueprint $table) {
            $table->foreign('demande_id')->references('id')->on('demandes')->nullOnDelete();
        });

        Schema::table('photos_documents', function (Blueprint $table) {
            $table->index(['client_id', 'type_document'], 'photos_documents_client_id_type_document_index');
        });

        foreach (DB::table('photos_documents')->whereNotNull('client_id')->orderBy('id')->cursor() as $row) {
            if (! $row->chemin_fichier || str_starts_with((string) $row->chemin_fichier, 'photos/documents/clients/')) {
                continue;
            }
            if (! Storage::disk('public')->exists($row->chemin_fichier)) {
                continue;
            }
            $ext = pathinfo($row->chemin_fichier, PATHINFO_EXTENSION);
            $newBase = Str::random(40).($ext !== '' ? '.'.$ext : '');
            $newPath = 'photos/documents/clients/'.$row->client_id.'/'.$newBase;
            try {
                Storage::disk('public')->copy($row->chemin_fichier, $newPath);
                Storage::disk('public')->delete($row->chemin_fichier);
                DB::table('photos_documents')->where('id', $row->id)->update(['chemin_fichier' => $newPath]);
            } catch (\Throwable) {
                //
            }
        }
    }

    public function down(): void
    {
        throw new \RuntimeException('Migration irréversible (stockage documents par client).');
    }
};
