<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (\Illuminate\Support\Facades\DB::connection()->getDatabaseName() === config('database.connections.master.database')) { return; }
        Schema::create('leads', function (Blueprint $table) {
            $table->id();
            $table->string('code_lead_sys')->unique()->nullable();
            $table->string('nom_complet')->nullable();
            $table->string('entreprise')->nullable();
            $table->string('email')->unique();
            $table->boolean('assujeti_tva')->default(false)->comment('Assujetti à la TVA');
            $table->boolean('tva_affiche_facture')->default(false)->comment('TVA affichée sur la facture');
            $table->string('telephone')->nullable();
            $table->string('fonction')->nullable();
            
            // Relations
            $table->foreignId('source_leads_id')->nullable()->constrained('source_leads')->onDelete('set null');
            $table->foreignId('secteur_activite_id')->nullable()->constrained('secteur_activites_tiers')->onDelete('set null');
            
            // Informations du lead
            $table->enum('type', ['Particulier', 'Entreprise', 'Organisation'])->default('Particulier');
            $table->string('taille')->nullable(); // Taille de l'entreprise (1-5, 6-10, 11-20, 20-50, 51-100, 101 +)
            $table->enum('interet', ['FAIBLE', 'MOYEN', 'ELEVE'])->default('FAIBLE');
            $table->enum('etat_lead', ['NOUVEAU', 'QUALIFIE', 'PROPOSITION', 'GAGNE','PERDU','STANDBY'])->default('NOUVEAU');
            // Ajouter raison_perte_id après etat_lead
            $table->foreignId('raison_perte_id')->nullable()->constrained('raison_perte')->onDelete('set null');
            // Ajouter raison_gagne_id après raison_perte_id
            $table->foreignId('raison_gagne_id')->nullable()->constrained('raison_gagne')->onDelete('set null');
            $table->integer('score')->default(0); // Score du lead (0-100)
            $table->decimal('budget_estimatif', 15, 2)->nullable(); // Budget estimatif
            $table->decimal('budget_valide', 15, 2)->nullable(); // Budget valide
            $table->text('note_interne')->nullable();
            $table->timestamp('date_derniere_interaction')->nullable();
            // Ajouter les champs de statistiques après date_derniere_interaction
            $table->unsignedInteger('nombre_relance_planifie')->default(0);
            $table->unsignedInteger('nombre_relance_realise')->default(0);
            $table->unsignedInteger('nombre_activite_planifie')->default(0);
            $table->unsignedInteger('nombre_activite_realise')->default(0);
            $table->unsignedInteger('nombre_proposition_effectuee')->default(0);
            //date qualifié
            $table->timestamp('date_qualifie')->nullable();
            //date proposition
            $table->timestamp('date_proposition')->nullable();
            //date gagné
            $table->timestamp('date_gagne')->nullable();
            //date perdu
            $table->timestamp('date_perdu')->nullable();
            //date standby
            $table->timestamp('date_standby')->nullable();
            

            // Audit
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->unsignedBigInteger('delete_by')->nullable();
            
            $table->timestamps();
            $table->softDeletes();
            
            // Index pour les champs les plus utilisés dans les filtres et recherches
            $table->index('etat_lead', 'idx_leads_etat_lead');
            $table->index('source_leads_id', 'idx_leads_source_leads_id');
            $table->index('secteur_activite_id', 'idx_leads_secteur_activite_id');
            $table->index('type', 'idx_leads_type');
            $table->index('taille', 'idx_leads_taille');
            $table->index('interet', 'idx_leads_interet');
            $table->index('score', 'idx_leads_score');
            $table->index('date_derniere_interaction', 'idx_leads_date_derniere_interaction');
            $table->index('created_at', 'idx_leads_created_at');
            
            // Index composé pour les requêtes fréquentes (état + date)
            $table->index(['etat_lead', 'created_at'], 'idx_leads_etat_created');
            
            // Index pour la recherche textuelle
            $table->index('nom_complet', 'idx_leads_nom_complet');
            $table->index('entreprise', 'idx_leads_entreprise');
            $table->index('email', 'idx_leads_email');
            $table->index('code_lead_sys', 'idx_leads_code_lead_sys');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('leads');
    }
};

