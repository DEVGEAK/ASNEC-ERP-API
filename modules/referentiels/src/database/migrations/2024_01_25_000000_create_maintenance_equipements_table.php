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
        Schema::create('maintenance_equipements', function (Blueprint $table) {
            $table->id();

            // Numéro unique de maintenance
            $table->string('numero_maintenance', 20)->unique()->index();

            // Référence équipement
            $table->unsignedBigInteger('equipement_id');
            $table->string('numero_serie', 100)->nullable();

            // Type et nature de la maintenance
            $table->enum('type_maintenance', ['preventive', 'corrective', 'predictive', 'conditionnelle']);
            $table->enum('nature_intervention', ['inspection', 'nettoyage', 'reparation', 'remplacement', 'calibrage', 'mise_a_jour']);
            $table->enum('criticite', ['critique', 'haute', 'moyenne', 'basse'])->default('moyenne');

            // Description de l'intervention
            $table->string('titre', 255);
            $table->text('description_probleme')->nullable();
            $table->text('description_intervention')->nullable();

            // Planification
            $table->dateTime('date_planifiee');
            $table->decimal('duree_prevue_heures', 5, 2)->nullable();
            $table->integer('frequence_jours')->nullable()->comment('Pour maintenance préventive récurrente');

            // Exécution
            $table->dateTime('date_debut_reel')->nullable();
            $table->dateTime('date_fin_reel')->nullable();
            $table->decimal('duree_reelle_heures', 5, 2)->nullable();

            // Statut de la maintenance
            $table->enum('statut', [
                'planifiee',
                'en_cours',
                'terminee',
                'annulee',
                'reportee'
            ])->default('planifiee');

            // Coûts et ressources
            $table->decimal('cout_estime', 10, 2)->nullable();
            $table->decimal('cout_reel', 10, 2)->nullable();
            $table->text('pieces_utilisees')->nullable()->comment('JSON des pièces utilisées');
            $table->text('outils_necessaires')->nullable();

            // Résultats et observations
            $table->enum('resultat', ['reussi', 'echec', 'partiel'])->nullable();
            $table->text('observations')->nullable();
            $table->text('recommandations')->nullable();

            // Relation parent/enfant pour maintenances complexes
            $table->unsignedBigInteger('maintenance_parent_id')->nullable();
            $table->boolean('is_sous_maintenance')->default(false);

            // Personnel et responsabilités
            $table->unsignedBigInteger('technicien_responsable_id')->nullable();
            $table->text('equipe_intervention')->nullable()->comment('JSON des membres de l\'équipe');
            $table->unsignedBigInteger('validateur_id')->nullable();
            $table->dateTime('date_validation')->nullable();

            // Prochaine maintenance (pour préventive)
            $table->dateTime('prochaine_maintenance_prevue')->nullable();

            // Champs de suivi standard
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            // Index pour les performances
            $table->index(['equipement_id', 'statut']);
            $table->index(['date_planifiee']);
            $table->index(['type_maintenance', 'statut']);
            $table->index(['technicien_responsable_id']);
            $table->index(['maintenance_parent_id']);

            // Contraintes de clés étrangères
            //$table->foreign('equipement_id')->references('id_equipement')->on('equipements')->onDelete('cascade');
            $table->foreign('maintenance_parent_id')->references('id')->on('maintenance_equipements')->onDelete('set null');
            $table->foreign('technicien_responsable_id')->references('id')->on('users')->onDelete('set null');
            $table->foreign('validateur_id')->references('id')->on('users')->onDelete('set null');
            $table->foreign('created_by')->references('id')->on('users')->onDelete('set null');
            $table->foreign('updated_by')->references('id')->on('users')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('maintenance_equipements');
    }
};