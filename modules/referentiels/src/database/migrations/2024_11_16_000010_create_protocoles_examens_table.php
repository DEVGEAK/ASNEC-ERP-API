<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Exécute les migrations.
     */
    public function up(): void
    {
        Schema::create('protocoles_examens', function (Blueprint $table) {
            $table->id();

            // Clé étrangère vers examens
            $table->unsignedBigInteger('examen_id');

            // Informations principales du protocole
            $table->string('titre', 200);
            $table->text('description');

            // Détails du protocole (JSON)
            $table->json('etapes_protocole'); // Liste des étapes détaillées

            // Métadonnées
            $table->integer('duree_estimee_minutes')->nullable();
            $table->enum('niveau_complexite', ['Simple', 'Moyen', 'Complexe', 'Expert'])->default('Simple');
            $table->json('materiel_requis')->nullable(); // Liste du matériel nécessaire
            $table->text('precautions_particulieres')->nullable();

            // Organisation et ordre
            $table->integer('ordre_execution')->default(1);

            // Statut
            $table->boolean('actif')->default(true);

            // Audit
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            // Index et contraintes
            $table->index(['examen_id', 'actif']);
            $table->index(['niveau_complexite', 'actif']);
            $table->index(['ordre_execution']);
            $table->index(['created_at']);

            // Clés étrangères
            $table->foreign('examen_id')->references('id')->on('examens')->onDelete('cascade');
            $table->foreign('created_by')->references('id')->on('users')->onDelete('set null');
            $table->foreign('updated_by')->references('id')->on('users')->onDelete('set null');
        });
    }

    /**
     * Annule les migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('protocoles_examens');
    }
};