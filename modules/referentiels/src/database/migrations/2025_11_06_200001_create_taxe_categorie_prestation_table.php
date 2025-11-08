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
        if (!Schema::hasTable('taxe_categorie_prestation')) {
            Schema::create('taxe_categorie_prestation', function (Blueprint $table) {
                $table->id();
                $table->foreignId('taxe_id')->constrained('taxes')->onDelete('cascade');
                $table->foreignId('categorie_prestation_id')->constrained('categorie_prestations')->onDelete('cascade');
                $table->timestamps();
                
                // Index unique pour éviter les doublons
                $table->unique(['taxe_id', 'categorie_prestation_id'], 'taxe_categorie_prestation_unique');
                
                // Index pour améliorer les performances
                $table->index('taxe_id');
                $table->index('categorie_prestation_id');
            });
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

