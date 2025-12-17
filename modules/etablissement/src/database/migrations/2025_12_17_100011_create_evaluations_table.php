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
        Schema::create('evaluations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('department_id');
            $table->unsignedBigInteger('classe_id');
            $table->unsignedBigInteger('matiere_id');
            $table->unsignedBigInteger('enseignant_id'); // FK vers agents (type = 'Enseignant')
            $table->unsignedBigInteger('annee_scolaire_id');
            $table->unsignedBigInteger('periode_id');
            $table->enum('type', ['devoir', 'composition'])->default('devoir');
            $table->string('libelle');
            $table->date('date_evaluation');
            $table->decimal('note_sur', 5, 2)->default(20.00);
            $table->boolean('actif')->default(true);
            $table->timestamps();
            $table->softDeletes();

            // Clés étrangères
            $table->foreign('department_id')->references('id')->on('departments')->onDelete('cascade');
            $table->foreign('classe_id')->references('id')->on('classes')->onDelete('cascade');
            $table->foreign('matiere_id')->references('id')->on('matieres')->onDelete('cascade');
            $table->foreign('enseignant_id')->references('id')->on('agents')->onDelete('cascade');
            $table->foreign('annee_scolaire_id')->references('id')->on('annees_scolaires')->onDelete('cascade');
            $table->foreign('periode_id')->references('id')->on('periodes')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('evaluations');
    }
};

