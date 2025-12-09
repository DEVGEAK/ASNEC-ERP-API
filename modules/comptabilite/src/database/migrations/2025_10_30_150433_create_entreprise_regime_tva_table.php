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
        Schema::create('entreprise_regime_tva', function (Blueprint $table) {
            $table->id();

            // Références
            $table->foreignId('entreprise_id')->constrained('entreprises')->onDelete('cascade')->comment('Référence vers l\'entreprise');
            
            // Contrainte conditionnelle : seulement si la table regimes_tva existe
            if (Schema::hasTable('regimes_tva')) {
                $table->foreignId('regime_tva_id')->constrained('regimes_tva')->onDelete('restrict')->comment('Référence vers le régime TVA');
            } else {
                $table->unsignedBigInteger('regime_tva_id')->nullable()->comment('Référence vers le régime TVA (table regimes_tva non disponible)');
            }

            // Période de validité
            $table->date('date_debut')->comment('Date de début d\'application');
            $table->date('date_fin')->nullable()->comment('Date de fin (NULL si toujours actif)');

            // État
            $table->boolean('actif')->default(true)->comment('Régime actif pour cette entreprise');

            $table->timestamps();

            // Index
            $table->index('entreprise_id');
            $table->index('regime_tva_id');
            $table->index(['date_debut', 'date_fin']);
            $table->index('actif');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('entreprise_regime_tva');
    }
};
