<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * COMPLÉMENT HARMONISATION OPPORTUNITES
     * Ajouter les champs manquants de la migration précédente
     */
    public function up(): void
    {
        Schema::table('opportunites', function (Blueprint $table) {
            // Ajout foreign key pour secteur_activite_id (colonne existe déjà)
            $table->foreign('secteur_activite_id')
                  ->references('id')
                  ->on('secteur_activites_tiers')
                  ->nullOnDelete();

            // Taille entreprise (héritée du lead)
            $table->enum('taille', ['1-5', '6-10', '11-20', '20-50', '51-100', '101 +'])->nullable()
                  ->after('secteur_activite_id')
                  ->comment('Taille entreprise héritée du lead');

            // Niveau d'intérêt (hérité du lead)
            $table->enum('interet', ['FAIBLE', 'MOYEN', 'ELEVE'])->nullable()
                  ->after('taille')
                  ->comment('Niveau d\'intérêt hérité du lead');

            // Date de conversion lead → opportunité
            $table->timestamp('date_conversion_lead')->nullable()
                  ->after('date_creation')
                  ->comment('Date de conversion depuis le lead');

            // Ajouter la foreign key vers raison_perte
            $table->foreignId('raison_perte_id')->nullable()
                  ->after('score_priorite')
                  ->constrained('raison_perte')
                  ->nullOnDelete()
                  ->comment('Raison de perte si opportunité perdue');

            // Champs compteurs (comme Lead)
            $table->integer('nombre_activite_planifie')->default(0)
                  ->after('description')
                  ->comment('Nombre d\'activités planifiées');

            $table->integer('nombre_activite_realise')->default(0)
                  ->after('nombre_activite_planifie')
                  ->comment('Nombre d\'activités réalisées');

            $table->integer('nombre_relance_planifie')->default(0)
                  ->after('nombre_activite_realise')
                  ->comment('Nombre de relances planifiées');

            $table->integer('nombre_relance_realise')->default(0)
                  ->after('nombre_relance_planifie')
                  ->comment('Nombre de relances réalisées');

            $table->integer('nombre_proposition_effectuee')->default(0)
                  ->after('nombre_relance_realise')
                  ->comment('Nombre de propositions commerciales');
        });

        // Supprimer les colonnes obsolètes dans une transaction séparée
        Schema::table('opportunites', function (Blueprint $table) {
            // Supprimer budget_confirme (inutile)
            if (Schema::hasColumn('opportunites', 'budget_confirme')) {
                $table->dropColumn('budget_confirme');
            }

            // Supprimer motif_perte (remplacé par raison_perte_id)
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
        });
    }
};
