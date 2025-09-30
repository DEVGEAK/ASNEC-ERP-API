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
        Schema::create('valeurs_reference', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('parametre_analyse_id');
            $table->enum('sexe', ['M', 'F', 'Tous'])->nullable();
            $table->integer('age_min')->nullable();
            $table->integer('age_max')->nullable();
            $table->string('condition_physiologique', 50)->nullable();
            $table->integer('semaine_grossesse')->nullable();
            $table->decimal('valeur_min', 10, 2)->nullable();
            $table->decimal('valeur_max', 10, 2)->nullable();
            $table->string('valeur_texte', 200)->nullable();
            $table->string('unite', 20);
            $table->string('population', 50)->nullable();
            $table->text('commentaire')->nullable();
            $table->boolean('actif')->default(true);
            $table->timestamps();

            // Foreign keys
            $table->foreign('parametre_analyse_id')->references('id')->on('parametres_analyse')->onDelete('cascade');

            // Indexes
            $table->index(['parametre_analyse_id']);
            $table->index(['sexe']);
            $table->index(['actif']);

            // Note: Check constraints should be handled at application level
            // - valeur_min < valeur_max
            // - age_min <= age_max
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('valeurs_reference');
    }
};