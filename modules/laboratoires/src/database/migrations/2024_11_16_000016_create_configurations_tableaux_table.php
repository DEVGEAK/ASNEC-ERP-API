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
        Schema::create('configurations_tableaux', function (Blueprint $table) {
            $table->id();

            // Lien examen
            $table->unsignedBigInteger('examen_id');

            // Identification
            $table->string('nom_tableau', 100);
            $table->string('code_tableau', 50)->nullable();

            // Structure lignes
            $table->json('structure_lignes')->comment('Configuration lignes');

            // Structure colonnes
            $table->json('structure_colonnes')->comment('Configuration colonnes');

            // Type cellule
            $table->enum('type_cellule', ['SELECT', 'INPUT', 'CHECKBOX', 'RADIO', 'READONLY'])->default('SELECT');

            // Valeurs possibles
            $table->json('valeurs_possibles')->nullable()->comment('Valeurs cellules (S, I, R pour antibiogramme)');

            // Comportement
            $table->boolean('edition_en_ligne')->default(true);
            $table->boolean('validation_immediate')->default(false);

            // Style
            $table->json('style_tableau')->nullable()->comment('CSS tableau');

            // Gestion
            $table->boolean('actif')->default(true);

            // Audit
            $table->timestamps();

            // Foreign keys
            $table->foreign('examen_id')->references('id')->on('examens')->onDelete('cascade');

            // Indexes
            $table->index(['examen_id']);
            $table->index(['code_tableau']);
            $table->index(['actif']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('configurations_tableaux');
    }
};
