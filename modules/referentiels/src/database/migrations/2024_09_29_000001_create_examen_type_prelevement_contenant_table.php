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
        Schema::create('examen_type_prelevement_contenant', function (Blueprint $table) {
            $table->id();
            $table->string('libelle');
            $table->unsignedBigInteger('examen_id');
            $table->unsignedBigInteger('type_prelevement_id');
            $table->unsignedBigInteger('contenant_id');
            $table->integer('quantite')->default(1);
            $table->integer('ordre_priorite')->default(1);
            $table->boolean('obligatoire')->default(true);
            $table->text('commentaire')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            // Index pour améliorer les performances
            $table->index(['examen_id', 'ordre_priorite']);
            $table->index('type_prelevement_id');
            $table->index('contenant_id');

            // Contraintes d'unicité
            $table->unique(['examen_id', 'type_prelevement_id', 'contenant_id'], 'unique_examen_type_contenant');
            $table->unique(['examen_id', 'ordre_priorite'], 'unique_examen_priorite');

            // Clés étrangères
            $table->foreign('type_prelevement_id')->references('id')->on('type_prelevements')->onDelete('cascade');
            $table->foreign('contenant_id')->references('id_contenant')->on('contenants')->onDelete('cascade');
            $table->foreign('created_by')->references('id')->on('users')->onDelete('set null');
            $table->foreign('updated_by')->references('id')->on('users')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('examen_type_prelevement_contenant');
    }
};