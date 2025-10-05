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
        Schema::create('valeurs_predefinies', function (Blueprint $table) {
            $table->id();

            // Lien paramètre
            $table->unsignedBigInteger('parametre_analyse_id');

            // Valeur
            $table->string('valeur', 200)->comment('Texte affiché');
            $table->string('code', 20)->comment('Code technique');

            // Affichage
            $table->integer('ordre_affichage')->default(1);

            // Interprétation
            $table->string('interpretation', 50)->nullable()->comment('Signification (ex: ≈ 1 g/l)');

            // Visuel
            $table->string('couleur_affichage', 20)->nullable()->comment('green, red, orange, yellow, gray, blue');
            $table->string('icone', 50)->nullable();

            // Comportement
            $table->boolean('necessite_commentaire')->default(false);
            $table->boolean('valeur_par_defaut')->default(false);

            // Gestion
            $table->boolean('actif')->default(true);

            // Audit
            $table->timestamps();

            // Foreign keys
            $table->foreign('parametre_analyse_id')->references('id')->on('parametres_analyse')->onDelete('cascade');

            // Indexes
            $table->index(['parametre_analyse_id']);
            $table->index(['ordre_affichage']);
            $table->index(['code']);
            $table->index(['actif']);

            // Unique constraint
            $table->unique(['parametre_analyse_id', 'code']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('valeurs_predefinies');
    }
};
