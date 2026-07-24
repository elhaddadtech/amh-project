<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('demande_types', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('libelle', 100);
            $table->text('description')->nullable();
            $table->json('workflow_definition')->nullable();
            $table->boolean('actif')->default(true);
            $table->timestamps();
        });

        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('libelle', 50);
            $table->integer('niveau')->default(0);
            $table->boolean('actif')->default(true);
        });

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('nom', 100);
            $table->string('email', 100)->unique();
            $table->string('password');
            $table->string('role', 20);
            $table->string('telephone', 20)->nullable();
            $table->boolean('active')->default(true);
            $table->longText('signature_data')->nullable();
            $table->string('signature_image_path', 500)->nullable();
            $table->timestamp('date_creation_signature')->nullable();
            $table->boolean('signature_active')->default(true);
            $table->rememberToken();
            $table->timestamp('email_verified_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('materiels_controle', function (Blueprint $table) {
            $table->id();
            $table->string('code_amh', 10)->unique();
            $table->string('designation', 100);
            $table->string('categorie', 50)->nullable();
            $table->boolean('actif')->default(true);
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('questions_controle', function (Blueprint $table) {
            $table->id();
            $table->string('categorie', 50);
            $table->text('question_text');
            $table->enum('type_reponse', ['ok_nok', 'valeur', 'texte', 'select']);
            $table->json('options_select')->nullable();
            $table->decimal('seuil_vai', 10, 2)->nullable();
            $table->decimal('seuil_vp', 10, 2)->nullable();
            $table->integer('ordre')->default(0);
            $table->boolean('obligatoire')->default(true);
            $table->boolean('actif')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('causes_rejet', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('libelle', 100);
            $table->text('description')->nullable();
            $table->boolean('actif')->default(true);
        });

        Schema::create('workflow_configs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('type_demande_id')->constrained('demande_types')->cascadeOnDelete();
            $table->string('sequence_role', 20);
            $table->integer('ordre');
            $table->boolean('est_final')->default(false);
            $table->integer('delai_heures')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('clients', function (Blueprint $table) {
            $table->id();
            $table->string('nom', 100);
            $table->string('ice', 50)->nullable()->unique();
            $table->string('cin', 50)->nullable();
            $table->text('adresse')->nullable();
            $table->string('telephone', 20)->nullable();
            $table->string('email', 100)->nullable();
            $table->string('contact_personne', 100)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('vehicules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained('clients');
            $table->string('immatriculation', 20);
            $table->index('immatriculation');
            $table->string('numero_chassis', 50);
            $table->index('numero_chassis');
            $table->string('marque', 50);
            $table->string('type_vehicule', 50);
            $table->date('date_mec')->nullable();
            $table->integer('kilometrage_actuel')->nullable();
            $table->string('proprietaire', 100)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('chronotachygraphes', function (Blueprint $table) {
            $table->id();
            $table->string('marque', 50);
            $table->string('type_modele', 50)->nullable();
            $table->string('numero_serie', 50)->unique();
            $table->year('annee_fabrication')->nullable();
            $table->string('numero_homologation', 50)->nullable();
            $table->integer('v_max')->nullable();
            $table->enum('voltage', ['12V', '24V'])->nullable();
            $table->decimal('circonference_installee', 10, 2)->nullable();
            $table->decimal('circonference_corrigee', 10, 2)->nullable();
            $table->decimal('coefficient_w_installe', 10, 2)->nullable();
            $table->decimal('coefficient_w_corrige', 10, 2)->nullable();
            $table->decimal('constante_k_installe', 10, 2)->nullable();
            $table->decimal('constante_k_corrige', 10, 2)->nullable();
            $table->date('date_installation')->nullable();
            $table->date('date_dernier_controle')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('demandes', function (Blueprint $table) {
            $table->id();
            $table->string('numero_demande', 50)->unique();
            $table->foreignId('type_demande_id')->constrained('demande_types');
            $table->foreignId('client_id')->constrained('clients');
            $table->foreignId('vehicule_id')->constrained('vehicules');
            $table->foreignId('chronotachygraphe_id')->nullable()->constrained('chronotachygraphes')->nullOnDelete();
            $table->string('chauffeur_nom', 100)->nullable();
            $table->string('chauffeur_cin', 50)->nullable();
            $table->string('chauffeur_tel', 20)->nullable();
            $table->enum('statut', ['brouillon', 'en_attente_affectation', 'en_cours', 'terminee_technicien', 'en_attente_validation_rts', 'validee', 'rejetee', 'annulee'])->default('brouillon');
            $table->string('workflow_stage', 50)->nullable();
            $table->integer('current_phase')->default(1);
            $table->string('numero_ordre_service', 50)->nullable();
            $table->string('numero_rapport_verification', 50)->nullable();
            $table->string('numero_certificat', 50)->nullable();
            $table->string('pdf_final_path', 500)->nullable();
            $table->timestamp('date_demande')->useCurrent();
            $table->timestamp('date_acceptation_client')->nullable();
            $table->timestamp('date_debut_traitement')->nullable();
            $table->timestamp('date_fin_traitement')->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['statut', 'date_demande']);
            $table->index('client_id');
            $table->index('vehicule_id');
            $table->index('assigned_to');
        });

        Schema::create('workflow_affectations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('demande_id')->constrained('demandes')->cascadeOnDelete();
            $table->string('etape', 50);
            $table->string('role_cible', 20);
            $table->foreignId('assigne_a')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('assigne_par')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('date_debut')->nullable();
            $table->timestamp('date_fin')->nullable();
            $table->enum('statut', ['en_attente', 'en_cours', 'terminee', 'rejetee', 'annulee'])->default('en_attente');
            $table->text('commentaire')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['demande_id', 'statut']);
        });

        Schema::create('historique_demandes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('demande_id')->constrained('demandes')->cascadeOnDelete();
            $table->string('ancien_statut', 50)->nullable();
            $table->string('nouveau_statut', 50)->nullable();
            $table->foreignId('utilisateur_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('commentaire')->nullable();
            $table->timestamp('date_changement')->useCurrent();
        });

        Schema::create('interventions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('demande_id')->constrained('demandes')->cascadeOnDelete();
            $table->integer('phase');
            $table->enum('type_intervention', ['installation', 'vai', 'vp']);
            $table->foreignId('technicien_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('date_intervention');
            $table->time('heure_debut')->nullable();
            $table->time('heure_fin')->nullable();
            $table->decimal('temperature_controle', 5, 2)->nullable();
            $table->enum('lieu_controle', ['piste', 'center'])->nullable();
            $table->text('observations_generales')->nullable();
            $table->timestamps();
            $table->index(['demande_id', 'technicien_id']);
        });

        Schema::create('conditions_prealables', function (Blueprint $table) {
            $table->id();
            $table->foreignId('intervention_id')->unique()->constrained('interventions')->cascadeOnDelete();
            $table->boolean('vehicule_a_vide')->nullable();
            $table->boolean('vehicule_en_bon_etat')->nullable();
            $table->decimal('pression_ag', 5, 2)->nullable();
            $table->decimal('pression_ad', 5, 2)->nullable();
            $table->decimal('pression_arg', 5, 2)->nullable();
            $table->decimal('pression_ard', 5, 2)->nullable();
            $table->decimal('usure_ag', 5, 2)->nullable();
            $table->decimal('usure_ad', 5, 2)->nullable();
            $table->decimal('usure_arg', 5, 2)->nullable();
            $table->decimal('usure_ard', 5, 2)->nullable();
            $table->string('marque_pneu', 50)->nullable();
            $table->string('reference_pneu', 50)->nullable();
        });

        Schema::create('plombages_controle', function (Blueprint $table) {
            $table->id();
            $table->foreignId('intervention_id')->unique()->constrained('interventions')->cascadeOnDelete();
            $table->boolean('plombage_tachygraphe')->nullable();
            $table->boolean('plombage_capteur')->nullable();
            $table->boolean('plombage_connexions')->nullable();
            $table->boolean('plaque_installation_presente')->nullable();
            $table->boolean('plaque_installation_plombee')->nullable();
            $table->text('observations')->nullable();
        });

        Schema::create('controle_disque', function (Blueprint $table) {
            $table->id();
            $table->foreignId('intervention_id')->unique()->constrained('interventions')->cascadeOnDelete();
            $table->integer('kilometrage_avant')->nullable();
            $table->integer('kilometrage_apres')->nullable();
            $table->integer('distance_parcourue')->nullable();
            $table->decimal('horloge_valeur', 10, 2)->nullable();
            $table->boolean('horloge_conforme')->nullable();
            $table->decimal('distance_valeur', 10, 2)->nullable();
            $table->boolean('distance_conforme')->nullable();
            $table->json('tests_activite')->nullable();
        });

        Schema::create('essais_metrologiques', function (Blueprint $table) {
            $table->id();
            $table->foreignId('intervention_id')->unique()->constrained('interventions')->cascadeOnDelete();
            $table->decimal('l_moyen_mm', 10, 2)->nullable();
            $table->decimal('l_ins_mm', 10, 2)->nullable();
            $table->decimal('l_cor_mm', 10, 2)->nullable();
            $table->decimal('w1', 10, 2)->nullable();
            $table->decimal('w2', 10, 2)->nullable();
            $table->decimal('w3', 10, 2)->nullable();
            $table->decimal('w_moyen', 10, 2)->nullable();
            $table->decimal('w_ins', 10, 2)->nullable();
            $table->decimal('w_cor', 10, 2)->nullable();
            $table->decimal('k_ins', 10, 2)->nullable();
            $table->decimal('k_cor', 10, 2)->nullable();
            $table->boolean('compatible_etalonnage')->nullable();
            $table->text('refus_incompatibilite')->nullable();
        });

        Schema::create('test_1000m', function (Blueprint $table) {
            $table->id();
            $table->foreignId('intervention_id')->unique()->constrained('interventions')->cascadeOnDelete();
            $table->decimal('vitesse_banc_kmh', 10, 2)->nullable();
            $table->decimal('vitesse_chrono_kmh', 10, 2)->nullable();
            $table->decimal('ecart_vitesse_kmh', 10, 2)->nullable();
            $table->decimal('distance_banc_m', 10, 2)->nullable();
            $table->decimal('distance_chrono_m', 10, 2)->nullable();
            $table->decimal('ecart_distance_pct', 10, 2)->nullable();
            $table->boolean('conforme')->nullable();
        });

        Schema::create('reponses_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('intervention_id')->constrained('interventions')->cascadeOnDelete();
            $table->foreignId('question_id')->constrained('questions_controle');
            $table->boolean('reponse_ok_nok')->nullable();
            $table->decimal('reponse_valeur', 10, 2)->nullable();
            $table->text('reponse_texte')->nullable();
            $table->text('observation')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('rejets_demande', function (Blueprint $table) {
            $table->id();
            $table->foreignId('demande_id')->constrained('demandes')->cascadeOnDelete();
            $table->foreignId('workflow_affectation_id')->nullable()->constrained('workflow_affectations')->nullOnDelete();
            $table->foreignId('cause_id')->nullable()->constrained('causes_rejet')->nullOnDelete();
            $table->text('description');
            $table->text('commentaire_rejeteur')->nullable();
            $table->boolean('peut_etre_ressoumis')->default(false);
            $table->timestamp('date_rejet')->useCurrent();
            $table->foreignId('rejete_par')->nullable()->constrained('users')->nullOnDelete();
        });

        Schema::create('photos_vehicule', function (Blueprint $table) {
            $table->id();
            $table->foreignId('intervention_id')->constrained('interventions')->cascadeOnDelete();
            $table->string('type_photo', 50);
            $table->string('description', 255)->nullable();
            $table->string('chemin_fichier', 500);
            $table->timestamp('date_prise')->useCurrent();
            $table->foreignId('prise_par')->nullable()->constrained('users')->nullOnDelete();
            $table->index('intervention_id');
        });

        Schema::create('photos_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('demande_id')->constrained('demandes')->cascadeOnDelete();
            $table->string('type_document', 50);
            $table->string('chemin_fichier', 500);
            $table->string('description', 255)->nullable();
            $table->timestamp('date_scan')->useCurrent();
            $table->foreignId('scan_par')->nullable()->constrained('users')->nullOnDelete();
            $table->index('demande_id');
        });

        Schema::create('validations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('demande_id')->constrained('demandes')->cascadeOnDelete();
            $table->foreignId('intervention_id')->nullable()->constrained('interventions')->nullOnDelete();
            $table->string('type_validation', 50);
            $table->foreignId('utilisateur_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('nom_externe', 100)->nullable();
            $table->longText('signature_data')->nullable();
            $table->string('signature_path', 500)->nullable();
            $table->timestamp('date_validation')->useCurrent();
            $table->text('commentaire')->nullable();
            $table->index('demande_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('validations');
        Schema::dropIfExists('photos_documents');
        Schema::dropIfExists('photos_vehicule');
        Schema::dropIfExists('rejets_demande');
        Schema::dropIfExists('reponses_questions');
        Schema::dropIfExists('test_1000m');
        Schema::dropIfExists('essais_metrologiques');
        Schema::dropIfExists('controle_disque');
        Schema::dropIfExists('plombages_controle');
        Schema::dropIfExists('conditions_prealables');
        Schema::dropIfExists('interventions');
        Schema::dropIfExists('historique_demandes');
        Schema::dropIfExists('workflow_affectations');
        Schema::dropIfExists('demandes');
        Schema::dropIfExists('chronotachygraphes');
        Schema::dropIfExists('vehicules');
        Schema::dropIfExists('clients');
        Schema::dropIfExists('workflow_configs');
        Schema::dropIfExists('causes_rejet');
        Schema::dropIfExists('questions_controle');
        Schema::dropIfExists('materiels_controle');
        Schema::dropIfExists('users');
        Schema::dropIfExists('roles');
        Schema::dropIfExists('demande_types');
    }
};
