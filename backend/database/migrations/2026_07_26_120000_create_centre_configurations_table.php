<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('centre_configurations', function (Blueprint $table) {
            $table->id();
            $table->string('centre_nom')->default('AMH CONTRÔLE');
            $table->string('agrement_numero')->default('M.01.36.34.22');
            $table->string('agrement_date', 50)->default('24/11/2025');
            $table->string('marque_identification')->default('A.M.H.C');
            $table->string('ville')->default('TANGER');
            $table->string('adresse')->nullable()->default('Z.I GENAYA LOT 435 RDC GZENAYA');
            $table->string('telephone')->nullable()->default('08647402');
            $table->string('email')->nullable()->default('amhcontroltanger@gmail.com');
            $table->string('ice')->nullable()->default('002616887000015');
            $table->string('rc')->nullable()->default('108613');
            $table->string('patente')->nullable()->default('52901877');
            $table->string('if_fiscal')->nullable()->default('45993444');
            $table->string('cnss')->nullable()->default('2806237');

            $table->string('doc_ordre_service_reference')->default('EN-VER -02');
            $table->string('doc_ordre_service_version')->default('06');
            $table->string('doc_rapport_verification_reference')->default('EN-VER-01');
            $table->string('doc_rapport_verification_version')->default('02');
            $table->string('doc_rapport_rejet_reference')->default('EN-VER-REJ');
            $table->string('doc_rapport_rejet_version')->default('01');
            $table->string('doc_fiche_installation_reference')->default('EN-VER-14');
            $table->string('doc_fiche_installation_version')->default('02');
            $table->string('doc_fiche_intervention_vai_reference')->default('EN-VER -03');
            $table->string('doc_fiche_intervention_vai_version')->default('05');
            $table->string('doc_fiche_intervention_vp_reference')->default('EN-VER-12');
            $table->string('doc_fiche_intervention_vp_version')->default('01');
            $table->string('doc_certificat_installation_reference')->default('EN-VER-04');
            $table->string('doc_certificat_installation_version')->default('V 01');
            $table->string('doc_certificat_installation_titre')->default("CERTIFICAT D'INSTALLATION DU CHRONOTACHYGRAPHE");
            $table->string('doc_certificat_vp_reference')->default('EN-VER-10');
            $table->string('doc_certificat_vp_version')->default('V 01');
            $table->string('doc_certificat_vp_titre')->default('Vérification périodique des chronotachygraphe');

            $table->timestamps();
        });

        $defaults = \App\Models\CentreConfiguration::defaultAttributes();

        DB::table('centre_configurations')->insert(array_merge(
            ['id' => 1],
            array_intersect_key($defaults, array_flip([
                'centre_nom', 'agrement_numero', 'agrement_date', 'marque_identification',
                'ville', 'adresse', 'telephone', 'email', 'ice', 'rc', 'patente', 'if_fiscal', 'cnss',
                'doc_ordre_service_reference', 'doc_ordre_service_version',
                'doc_rapport_verification_reference', 'doc_rapport_verification_version',
                'doc_rapport_rejet_reference', 'doc_rapport_rejet_version',
                'doc_fiche_installation_reference', 'doc_fiche_installation_version',
                'doc_fiche_intervention_vai_reference', 'doc_fiche_intervention_vai_version',
                'doc_fiche_intervention_vp_reference', 'doc_fiche_intervention_vp_version',
                'doc_certificat_installation_reference', 'doc_certificat_installation_version',
                'doc_certificat_installation_titre',
                'doc_certificat_vp_reference', 'doc_certificat_vp_version', 'doc_certificat_vp_titre',
            ])),
            ['created_at' => now(), 'updated_at' => now()],
        ));
    }

    public function down(): void
    {
        Schema::dropIfExists('centre_configurations');
    }
};
