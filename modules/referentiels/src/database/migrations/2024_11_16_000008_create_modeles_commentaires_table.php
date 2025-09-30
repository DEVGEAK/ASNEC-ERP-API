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
        Schema::create('modeles_commentaires', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('parametre_analyse_id')->nullable();
            $table->unsignedBigInteger('examen_id')->nullable();
            $table->string('titre', 100)->nullable();
            $table->text('commentaire');
            $table->enum('type_commentaire', ['Technique', 'Clinique', 'Recommandation', 'Conclusion']);
            $table->json('conditions_affichage')->nullable();
            $table->string('categorie', 50)->nullable();
            $table->string('mots_cles', 255)->nullable();
            $table->integer('utilisation_count')->default(0);
            $table->boolean('actif')->default(true);
            $table->timestamps();

            // Foreign keys
            $table->foreign('parametre_analyse_id')->references('id')->on('parametres_analyse')->onDelete('cascade');
            $table->foreign('examen_id')->references('id')->on('examens')->onDelete('cascade');

            // Indexes
            $table->index(['parametre_analyse_id']);
            $table->index(['examen_id']);
            $table->index(['type_commentaire']);
            $table->index(['categorie']);
            $table->index(['actif']);
            $table->index(['utilisation_count']);

            // Note: Check constraint (at least one of parametre_analyse_id or examen_id must be set) should be handled at application level
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('modeles_commentaires');
    }
};