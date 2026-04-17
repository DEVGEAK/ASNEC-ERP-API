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
        if (\Illuminate\Support\Facades\DB::connection()->getDatabaseName() === config('database.connections.master.database')) { return; }
        if (!Schema::hasTable('taxe_categorie_prestation')) {
            Schema::create('taxe_categorie_prestation', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('taxe_id');
                $table->foreignId('categorie_prestation_id')->constrained('categorie_prestations')->onDelete('cascade');
                $table->timestamps();
                
                // Index unique pour éviter les doublons
                $table->unique(['taxe_id', 'categorie_prestation_id'], 'taxe_categorie_prestation_unique');
                
                // Index pour améliorer les performances
                $table->index('taxe_id');
                $table->index('categorie_prestation_id');
            });

            // Ajouter la clé étrangère vers taxes si la table existe
            if (Schema::hasTable('taxes')) {
                Schema::table('taxe_categorie_prestation', function (Blueprint $table) {
                    $table->foreign('taxe_id')->references('id')->on('taxes')->onDelete('cascade');
                });
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('taxe_categorie_prestation');
    }
};

