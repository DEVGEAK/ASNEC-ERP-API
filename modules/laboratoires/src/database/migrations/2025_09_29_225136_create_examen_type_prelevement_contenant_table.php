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
            $table->string('libelle')->comment('Libellé descriptif de la configuration');

            // Clés étrangères
            $table->foreignId('examen_id')->comment('ID de l\'examen concerné');
            $table->foreignId('type_prelevement_id')
                ->constrained('type_prelevements')
                ->onDelete('cascade')
                ->comment('ID du type de prélèvement');
            $table->foreignId('contenant_id')->comment('ID du contenant nécessaire');

            // Configuration
            $table->integer('quantite')->default(1)->comment('Nombre de tubes/contenants nécessaires');
            $table->integer('ordre_priorite')->default(1)->comment('Ordre de prélèvement si plusieurs tubes');
            $table->boolean('obligatoire')->default(true)->comment('Indique si ce prélèvement est obligatoire');
            $table->text('commentaire')->nullable()->comment('Instructions spécifiques pour le prélèvement');

            // Champs d'audit
            $table->foreignId('created_by')->nullable()->constrained('users')->onDelete('set null')->comment('Utilisateur qui a créé l\'enregistrement');
            $table->foreignId('updated_by')->nullable()->constrained('users')->onDelete('set null')->comment('Utilisateur qui a modifié l\'enregistrement');

            $table->timestamps();
            $table->softDeletes();

            // Index pour améliorer les performances
            $table->index('examen_id');
            $table->index('type_prelevement_id');
            $table->index('contenant_id');
            $table->index(['examen_id', 'ordre_priorite']);
            $table->index(['examen_id', 'obligatoire']);

            // Index composite pour éviter les doublons
            $table->unique(['examen_id', 'type_prelevement_id', 'contenant_id'], 'unique_examen_type_contenant');

            // Index pour l'unicité de l'ordre de priorité par examen
            $table->unique(['examen_id', 'ordre_priorite'], 'unique_examen_ordre_priorite');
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