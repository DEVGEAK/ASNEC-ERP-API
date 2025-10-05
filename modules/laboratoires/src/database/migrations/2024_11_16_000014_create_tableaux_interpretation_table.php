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
        Schema::create('tableaux_interpretation', function (Blueprint $table) {
            $table->id();

            // Lien
            $table->unsignedBigInteger('parametre_analyse_id')->nullable();
            $table->unsignedBigInteger('examen_id')->nullable();

            // Tableau
            $table->string('nom_tableau', 100);
            $table->enum('type_tableau', ['PLAGE_VALEURS', 'MATRICE', 'CORRESPONDANCE', 'CHRONOLOGIQUE']);

            // Données structurées
            $table->json('structure_donnees')->comment('Données tableau');

            // Description
            $table->text('description')->nullable();
            $table->string('source_reference', 255)->nullable();

            // Affichage
            $table->integer('ordre_affichage')->default(1);
            $table->boolean('afficher_sur_rapport')->default(true);

            // Gestion
            $table->boolean('actif')->default(true);

            // Audit
            $table->timestamps();

            // Foreign keys
            $table->foreign('parametre_analyse_id')->references('id')->on('parametres_analyse')->onDelete('cascade');
            $table->foreign('examen_id')->references('id')->on('examens')->onDelete('cascade');

            // Indexes
            $table->index(['parametre_analyse_id']);
            $table->index(['examen_id']);
            $table->index(['type_tableau']);
            $table->index(['actif']);

            // Note: Check constraint (at least one of parametre_analyse_id or examen_id must be set) should be handled at application level
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tableaux_interpretation');
    }
};
