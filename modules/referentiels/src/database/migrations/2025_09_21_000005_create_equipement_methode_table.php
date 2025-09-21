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
        Schema::create('equipement_methode', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_equipement');
            $table->unsignedBigInteger('id_methode');
            $table->boolean('is_active')->default(true);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            
            $table->timestamps();

            // Index pour améliorer les performances
            $table->index(['id_equipement', 'id_methode']);
            $table->index('is_active');

            // Clés étrangères
            $table->foreign('id_equipement')->references('id_equipement')->on('equipements')->onDelete('cascade');
            $table->foreign('id_methode')->references('id_methode')->on('methode_analyses')->onDelete('cascade');

            // Contrainte d'unicité
            $table->unique(['id_equipement', 'id_methode']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('equipement_methode');
    }
};
