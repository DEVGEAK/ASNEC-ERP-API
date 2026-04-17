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
        // Vérifier si la table existe déjà (créée par une migration plus ancienne)
        if (Schema::hasTable('opportunites')) {
            return;
        }

        Schema::create('opportunites', function (Blueprint $table) {
            $table->id();
            $table->string('code_opportunite', 50)->unique()->comment('Format: OPP-2025-00123');
            $table->string('nom_opportunite')->comment('Titre descriptif de l\'affaire');
            $table->foreignId('lead_id')->nullable()->constrained('leads')->nullOnDelete()->comment('Lien vers le lead d\'origine');
            $table->foreignId('tiers_id')->nullable()->constrained('tiers')->nullOnDelete()->comment('Client/Entreprise concerné');
            $table->foreignId('categorie_opportunite_id')->nullable()->constrained('categorie_opportunite')->nullOnDelete()->comment('Catégorie de l\'opportunité');
            // Champs de synchronisation (hérités du lead)
            $table->foreignId('source_leads_id')->nullable()->constrained('source_leads')->nullOnDelete()->comment('Source commerciale héritée du lead');
            $table->foreignId('secteur_activite_id')->nullable()->constrained('secteur_activites_tiers')->nullOnDelete()->comment('Secteur hérité du lead');
            $table->enum('taille', ['1-5', '6-10', '11-20', '20-50', '51-100', '101 +'])->nullable()->comment('Taille entreprise héritée du lead');
            $table->enum('interet', ['FAIBLE', 'MOYEN', 'ELEVE'])->nullable()->comment('Niveau d\'intérêt hérité du lead');
            $table->enum('type_opportunite', ['Nouveau client', 'Upsell', 'Renouvellement', 'Cross-sell'])->default('Nouveau client');
            $table->dateTime('date_creation')->useCurrent();
            $table->timestamp('date_conversion_lead')->nullable()->comment('Date de conversion depuis le lead');
            $table->date('date_cloture_prevue')->comment('Date signature estimée');
            $table->date('date_cloture_reelle')->nullable()->comment('Date réelle de gain/perte');
            $table->enum('etape_pipeline', ['QUALIFIE', 'PROPOSITION', 'GAGNE', 'PERDU', 'STANDBY'])->default('QUALIFIE');
            $table->decimal('probabilite', 5, 2)->default(25.00)->comment('Probabilité de gain en %');
            $table->decimal('budget_estimatif', 15, 2)->comment('Montant estimé HT');
            $table->decimal('budget_valide', 15, 2)->nullable()->comment('Budget validé après validation client');
            $table->decimal('budget_final', 15, 2)->nullable()->comment('Montant réel signé');
            $table->enum('priorite', ['Critique', 'Haute', 'Moyenne', 'Basse'])->default('Moyenne');
            $table->integer('score_priorite')->default(50)->comment('Score calculé 0-100');
            $table->foreignId('raison_perte_id')->nullable()->constrained('raison_perte')->nullOnDelete()->comment('Raison de perte si opportunité perdue');
            $table->foreignId('competitor_choisi_id')->nullable()->constrained('competitors')->nullOnDelete()->comment('Concurrent si perdu');
            $table->string('prochaine_action')->nullable()->comment('Prochaine étape à effectuer');
            $table->date('date_prochaine_action')->nullable()->comment('Date de la prochaine action');
            $table->text('description')->nullable()->comment('Description détaillée de l\'opportunité');
            $table->string('telephone', 20)->nullable()->comment('Téléphone de l\'opportunité (copié depuis lead ou tiers)');
            $table->string('email', 100)->nullable()->comment('Email de l\'opportunité (copié depuis lead ou tiers)');
            // Champs d'audit (créateur et modificateur)
            $table->foreignId('created_by')->nullable()->constrained('users')->onDelete('set null')->comment('Utilisateur qui a créé l\'opportunité');
            $table->foreignId('updated_by')->nullable()->constrained('users')->onDelete('set null')->comment('Utilisateur qui a modifié l\'opportunité');
            // Champs compteurs (comme Lead)
            $table->integer('nombre_activite_planifie')->default(0)->comment('Nombre d\'activités planifiées');
            $table->integer('nombre_activite_realise')->default(0)->comment('Nombre d\'activités réalisées');
            $table->integer('nombre_relance_planifie')->default(0)->comment('Nombre de relances planifiées');
            $table->integer('nombre_relance_realise')->default(0)->comment('Nombre de relances réalisées');
            $table->integer('nombre_proposition_effectuee')->default(0)->comment('Nombre de propositions commerciales');
            $table->timestamps();
            $table->softDeletes();
            
            // Index pour les champs les plus utilisés dans les filtres et recherches
            $table->index('etape_pipeline', 'idx_opportunites_etape_pipeline');
            $table->index('type_opportunite', 'idx_opportunites_type_opportunite');
            $table->index('priorite', 'idx_opportunites_priorite');
            $table->index('lead_id', 'idx_opportunites_lead_id');
            $table->index('tiers_id', 'idx_opportunites_tiers_id');
            $table->index('secteur_activite_id', 'idx_opportunites_secteur_activite_id');
            $table->index('source_leads_id', 'idx_opportunites_source_leads_id');
            $table->index('probabilite', 'idx_opportunites_probabilite');
            $table->index('score_priorite', 'idx_opportunites_score_priorite');
            $table->index('budget_estimatif', 'idx_opportunites_budget_estimatif');
            $table->index('budget_valide', 'idx_opportunites_budget_valide');
            $table->index('date_cloture_prevue', 'idx_opportunites_date_cloture_prevue');
            $table->index('date_cloture_reelle', 'idx_opportunites_date_cloture_reelle');
            $table->index('date_creation', 'idx_opportunites_date_creation');
            $table->index('created_at', 'idx_opportunites_created_at');
            $table->index('raison_perte_id', 'idx_opportunites_raison_perte_id');
            $table->index('competitor_choisi_id', 'idx_opportunites_competitor_choisi_id');
            $table->index('created_by', 'idx_opportunites_created_by');
            $table->index('updated_by', 'idx_opportunites_updated_by');
            
            // Index composé pour les requêtes fréquentes (étape + date)
            $table->index(['etape_pipeline', 'created_at'], 'idx_opportunites_etape_created');
            $table->index(['etape_pipeline', 'date_cloture_prevue'], 'idx_opportunites_etape_cloture');
            
            // Index pour la recherche textuelle
            $table->index('nom_opportunite', 'idx_opportunites_nom_opportunite');
            $table->index('code_opportunite', 'idx_opportunites_code_opportunite');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('opportunites');
    }
};

