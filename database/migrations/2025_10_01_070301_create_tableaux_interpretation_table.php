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
            $table->unsignedBigInteger('parametre_id');
            $table->string('nom_tableau', 100);
            $table->string('critere_ligne', 50); // Ex: "semaine_grossesse"
            $table->string('critere_colonne', 50); // Ex: "taux"
            $table->json('donnees'); // Structure du tableau
            $table->boolean('actif')->default(true);
            $table->timestamps();
            $table->softDeletes();

            // Index et contraintes
            $table->index('parametre_id');
            $table->index(['parametre_id', 'actif']);

            // Foreign key
            $table->foreign('parametre_id')->references('id')->on('parametres_analyse')->onDelete('cascade');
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
