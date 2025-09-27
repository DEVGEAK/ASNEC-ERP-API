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
        Schema::create('equipements', function (Blueprint $table) {
            $table->id('id_equipement');
            $table->string('code_equipement', 50)->unique();
            $table->string('libelle', 255);
            $table->string('marque', 100)->nullable();
            $table->string('modele', 100)->nullable();
            $table->string('numero_serie', 100)->nullable()->unique();
            $table->unsignedBigInteger('type_equipement_id');
            $table->enum('statut', ['fonctionnel', 'maintenance', 'hors_service','en_panne','en_test'])->default('fonctionnel');
            $table->date('date_installation')->nullable();
            $table->date('date_derniere_maintenance')->nullable();
            $table->date('date_prochaine_maintenance')->nullable();
            $table->string('localisation', 255)->nullable();
            $table->boolean('actif')->default(true);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->unsignedBigInteger('deleted_by')->nullable();

            $table->timestamps();
            $table->softDeletes();

            // Index pour améliorer les performances
            $table->index(['actif', 'deleted_at']);
            $table->index('code_equipement');
            $table->index('statut');
            $table->index('type_equipement_id');
            $table->index('numero_serie');

            // Clé étrangère
            $table->foreign('type_equipement_id')->references('id_type_equipement')->on('type_equipements');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('equipements');
    }
};
