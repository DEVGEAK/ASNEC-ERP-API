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
        Schema::create('configurations_graphiques', function (Blueprint $table) {
            $table->id();

            // Lien
            $table->unsignedBigInteger('examen_id')->nullable();
            $table->unsignedBigInteger('parametre_analyse_id')->nullable();

            // Type graphique
            $table->enum('type_graphique', ['COURBE', 'PROFIL', 'ELECTROPHORESE', 'HISTOGRAMME', 'CAMEMBERT', 'BARRE']);

            // Configuration axes
            $table->json('axes_configuration')->nullable()->comment('{"axe_x": "Position migration", "axe_y": "Intensité (%)"}');

            // Zones référence
            $table->json('zones_reference')->nullable()->comment('Zones normales sur graphique');

            // Profils prédéfinis
            $table->json('profils_predefined')->nullable()->comment('Profils types (AA, AS, SS)');

            // Couleurs
            $table->json('couleurs')->nullable()->comment('Palette couleurs');

            // Options affichage
            $table->boolean('afficher_legende')->default(true);
            $table->boolean('afficher_grille')->default(true);
            $table->boolean('afficher_valeurs')->default(false);

            // Dimensions
            $table->integer('largeur')->default(800)->comment('Largeur en pixels');
            $table->integer('hauteur')->default(600)->comment('Hauteur en pixels');

            // Rapport
            $table->boolean('afficher_sur_rapport')->default(true);

            // Gestion
            $table->boolean('actif')->default(true);

            // Audit
            $table->timestamps();

            // Foreign keys
            $table->foreign('examen_id')->references('id')->on('examens')->onDelete('cascade');
            $table->foreign('parametre_analyse_id')->references('id')->on('parametres_analyse')->onDelete('cascade');

            // Indexes
            $table->index(['examen_id']);
            $table->index(['parametre_analyse_id']);
            $table->index(['type_graphique']);
            $table->index(['actif']);

            // Note: Check constraint (at least one of examen_id or parametre_analyse_id must be set) should be handled at application level
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('configurations_graphiques');
    }
};
