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
        Schema::table('leads', function (Blueprint $table) {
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
        Schema::table('leads', function (Blueprint $table) {
            // Supprimer tous les index créés
            $table->dropIndex('idx_leads_etat_lead');
            $table->dropIndex('idx_leads_source_leads_id');
            $table->dropIndex('idx_leads_secteur_activite_id');
            $table->dropIndex('idx_leads_type');
            $table->dropIndex('idx_leads_taille');
            $table->dropIndex('idx_leads_interet');
            $table->dropIndex('idx_leads_score');
            $table->dropIndex('idx_leads_date_derniere_interaction');
            $table->dropIndex('idx_leads_created_at');
            $table->dropIndex('idx_leads_etat_created');
            $table->dropIndex('idx_leads_nom_complet');
            $table->dropIndex('idx_leads_entreprise');
            $table->dropIndex('idx_leads_email');
            $table->dropIndex('idx_leads_code_lead_sys');
        });
    }
};
