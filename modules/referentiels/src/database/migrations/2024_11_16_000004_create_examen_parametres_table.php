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
        Schema::create('examen_parametres', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('examen_id');
            $table->unsignedBigInteger('parametre_id');
            $table->unsignedBigInteger('groupe_id')->nullable();
            $table->integer('ordre_affichage')->default(1);
            $table->boolean('obligatoire')->default(true);
            $table->boolean('afficher_dans_rapport')->default(true);
            $table->integer('largeur_colonne')->default(100);
            $table->timestamps();

            // Foreign keys
            $table->foreign('examen_id')->references('id')->on('examens')->onDelete('cascade');
            $table->foreign('parametre_id')->references('id')->on('parametres_analyse')->onDelete('cascade');
            $table->foreign('groupe_id')->references('id')->on('groupes_parametres')->onDelete('set null');

            // Unique constraint
            $table->unique(['examen_id', 'parametre_id']);

            // Indexes
            $table->index(['examen_id']);
            $table->index(['parametre_id']);
            $table->index(['ordre_affichage']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('examen_parametres');
    }
};