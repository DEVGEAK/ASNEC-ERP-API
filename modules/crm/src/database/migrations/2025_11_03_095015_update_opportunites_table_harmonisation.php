<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * HARMONISATION AVEC LEAD :
     * - Renommer montant_* en budget_*
     * - Remplacer motif_perte par raison_perte_id
     * - Supprimer budget_confirme
     * - Ajouter champs de synchronisation (source_leads_id, secteur_activite_id, etc.)
     */
    public function up(): void
    {
        Schema::table('opportunites', function (Blueprint $table) {
            // ========================================
            // 1. RENOMMER : montant_* → budget_*
            // ========================================
            // Vérifier si les colonnes existent avant de les renommer
            if (Schema::hasColumn('opportunites', 'montant_previsionnel') && !Schema::hasColumn('opportunites', 'budget_estimatif')) {
                $table->renameColumn('montant_previsionnel', 'budget_estimatif');
            }
            if (Schema::hasColumn('opportunites', 'montant_final') && !Schema::hasColumn('opportunites', 'budget_final')) {
                $table->renameColumn('montant_final', 'budget_final');
            }
        });

        // Attendre que le renommage soit effectif
        Schema::table('opportunites', function (Blueprint $table) {
            // ========================================
            // 2. AJOUTER : Champs de synchronisation
            // ========================================

            // Source commerciale (héritée du lead)
            if (!Schema::hasColumn('opportunites', 'source_leads_id')) {
                $table->foreignId('source_leads_id')->nullable()
                      ->after('tiers_id')
                      ->constrained('source_leads')
                      ->nullOnDelete()
                      ->comment('Source commerciale héritée du lead');
            }

            // Secteur d\'activité (hérité du lead)
            if (!Schema::hasColumn('opportunites', 'secteur_activite_id')) {
                $table->foreignId('secteur_activite_id')->nullable()
                      ->after('source_leads_id')
                      ->constrained('secteur_activites_tiers')
                      ->nullOnDelete()
                      ->comment('Secteur hérité du lead');
            }

            // Taille entreprise (héritée du lead)
            if (!Schema::hasColumn('opportunites', 'taille')) {
                $table->enum('taille', ['1-5', '6-10', '11-20', '20-50', '51-100', '101 +'])->nullable()
                      ->after('secteur_activite_id')
                      ->comment('Taille entreprise héritée du lead');
            }

            // Niveau d\'intérêt (hérité du lead)
            if (!Schema::hasColumn('opportunites', 'interet')) {
                $table->enum('interet', ['FAIBLE', 'MOYEN', 'ELEVE'])->nullable()
                      ->after('taille')
                      ->comment('Niveau d\'intérêt hérité du lead');
            }

            // Date de conversion lead → opportunité
            if (!Schema::hasColumn('opportunites', 'date_conversion_lead')) {
                $table->timestamp('date_conversion_lead')->nullable()
                      ->after('date_creation')
                      ->comment('Date de conversion depuis le lead');
            }

            // ========================================
            // 3. REMPLACER : motif_perte → raison_perte_id
            // ========================================

            // Ajouter la foreign key vers raison_perte
            if (!Schema::hasColumn('opportunites', 'raison_perte_id')) {
                $table->foreignId('raison_perte_id')->nullable()
                      ->after('score_priorite')
                      ->constrained('raison_perte')
                      ->nullOnDelete()
                      ->comment('Raison de perte si opportunité perdue');
            }

            // ========================================
            // 4. AJOUTER : Champs compteurs (comme Lead)
            // ========================================

            if (!Schema::hasColumn('opportunites', 'nombre_activite_planifie')) {
                $table->integer('nombre_activite_planifie')->default(0)
                      ->after('description')
                      ->comment('Nombre d\'activités planifiées');
            }

            if (!Schema::hasColumn('opportunites', 'nombre_activite_realise')) {
                $table->integer('nombre_activite_realise')->default(0)
                      ->after('nombre_activite_planifie')
                      ->comment('Nombre d\'activités réalisées');
            }

            if (!Schema::hasColumn('opportunites', 'nombre_relance_planifie')) {
                $table->integer('nombre_relance_planifie')->default(0)
                      ->after('nombre_activite_realise')
                      ->comment('Nombre de relances planifiées');
            }

            if (!Schema::hasColumn('opportunites', 'nombre_relance_realise')) {
                $table->integer('nombre_relance_realise')->default(0)
                      ->after('nombre_relance_planifie')
                      ->comment('Nombre de relances réalisées');
            }

            if (!Schema::hasColumn('opportunites', 'nombre_proposition_effectuee')) {
                $table->integer('nombre_proposition_effectuee')->default(0)
                      ->after('nombre_relance_realise')
                      ->comment('Nombre de propositions commerciales');
            }
        });

        // Attendre pour les suppressions
        Schema::table('opportunites', function (Blueprint $table) {
            // ========================================
            // 5. SUPPRIMER : Colonnes obsolètes
            // ========================================

            // Supprimer budget_confirme (inutile) si elle existe
            if (Schema::hasColumn('opportunites', 'budget_confirme')) {
                $table->dropColumn('budget_confirme');
            }

            // Supprimer motif_perte (remplacé par raison_perte_id) si elle existe
            if (Schema::hasColumn('opportunites', 'motif_perte')) {
                $table->dropColumn('motif_perte');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('opportunites', function (Blueprint $table) {
            // Restaurer les colonnes supprimées
            $table->boolean('budget_confirme')->default(false);
            $table->string('motif_perte')->nullable();
        });

        Schema::table('opportunites', function (Blueprint $table) {
            // Supprimer les nouvelles colonnes
            $table->dropForeign(['raison_perte_id']);
            $table->dropColumn('raison_perte_id');

            $table->dropColumn([
                'nombre_proposition_effectuee',
                'nombre_relance_realise',
                'nombre_relance_planifie',
                'nombre_activite_realise',
                'nombre_activite_planifie',
                'date_conversion_lead',
                'interet',
                'taille',
            ]);

            $table->dropForeign(['secteur_activite_id']);
            $table->dropColumn('secteur_activite_id');

            $table->dropForeign(['source_leads_id']);
            $table->dropColumn('source_leads_id');
        });

        // Renommer en dernier
        Schema::table('opportunites', function (Blueprint $table) {
            $table->renameColumn('budget_estimatif', 'montant_previsionnel');
            $table->renameColumn('budget_final', 'montant_final');
        });
    }
};
