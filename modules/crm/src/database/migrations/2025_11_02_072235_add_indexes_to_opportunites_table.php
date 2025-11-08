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
        Schema::table('opportunites', function (Blueprint $table) {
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
        Schema::table('opportunites', function (Blueprint $table) {
            // Supprimer tous les index créés
            $table->dropIndex('idx_opportunites_etape_pipeline');
            $table->dropIndex('idx_opportunites_type_opportunite');
            $table->dropIndex('idx_opportunites_priorite');
            $table->dropIndex('idx_opportunites_lead_id');
            $table->dropIndex('idx_opportunites_tiers_id');
            $table->dropIndex('idx_opportunites_secteur_activite_id');
            $table->dropIndex('idx_opportunites_source_leads_id');
            $table->dropIndex('idx_opportunites_probabilite');
            $table->dropIndex('idx_opportunites_score_priorite');
            $table->dropIndex('idx_opportunites_budget_estimatif');
            $table->dropIndex('idx_opportunites_budget_valide');
            $table->dropIndex('idx_opportunites_date_cloture_prevue');
            $table->dropIndex('idx_opportunites_date_cloture_reelle');
            $table->dropIndex('idx_opportunites_date_creation');
            $table->dropIndex('idx_opportunites_created_at');
            $table->dropIndex('idx_opportunites_raison_perte_id');
            $table->dropIndex('idx_opportunites_competitor_choisi_id');
            $table->dropIndex('idx_opportunites_etape_created');
            $table->dropIndex('idx_opportunites_etape_cloture');
            $table->dropIndex('idx_opportunites_nom_opportunite');
            $table->dropIndex('idx_opportunites_code_opportunite');
        });
    }
};

