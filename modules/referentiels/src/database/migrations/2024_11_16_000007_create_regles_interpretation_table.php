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
        Schema::create('regles_interpretation', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('parametre_analyse_id');
            $table->unsignedBigInteger('examen_id')->nullable();
            $table->string('nom_regle', 100);
            $table->text('condition_sql');
            $table->text('interpretation');
            $table->enum('niveau_alerte', ['Normal', 'Attention', 'Alerte', 'Critique']);
            $table->string('couleur', 20)->nullable();
            $table->text('message_technique')->nullable();
            $table->text('message_clinique')->nullable();
            $table->text('action_recommandee')->nullable();
            $table->integer('ordre_priorite');
            $table->boolean('actif')->default(true);
            $table->timestamps();

            // Foreign keys
            $table->foreign('parametre_analyse_id')->references('id')->on('parametres_analyse')->onDelete('cascade');
            $table->foreign('examen_id')->references('id')->on('examens')->onDelete('cascade');

            // Unique constraint pour ordre_priorite par parametre_id
            $table->unique(['parametre_analyse_id', 'ordre_priorite']);

            // Indexes
            $table->index(['parametre_analyse_id']);
            $table->index(['examen_id']);
            $table->index(['niveau_alerte']);
            $table->index(['actif']);
            $table->index(['ordre_priorite']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('regles_interpretation');
    }
};