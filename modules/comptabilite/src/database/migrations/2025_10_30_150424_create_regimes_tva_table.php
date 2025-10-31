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
        Schema::create('regimes_tva', function (Blueprint $table) {
            $table->id();
            $table->string('identifiant', 50)->unique()->comment('Identifiant unique du régime');

            // Informations de base
            $table->string('code_regime', 20)->unique()->comment('REEL, SIMPLIFIE, FRANCHISE, EXONERE');
            $table->string('libelle', 100)->comment('Nom du régime');
            $table->text('description')->nullable()->comment('Description complète');

            // Paramètres déclaratifs
            $table->enum('periodicite_declaration', ['mensuelle', 'trimestrielle', 'annuelle'])->comment('Périodicité des déclarations');
            $table->decimal('seuil_ca_minimum', 15, 2)->nullable()->comment('CA minimum pour ce régime');
            $table->decimal('seuil_ca_maximum', 15, 2)->nullable()->comment('CA maximum pour ce régime');

            // Obligations
            $table->text('obligation_facturation')->nullable()->comment('Obligations sur les factures');
            $table->text('obligation_declaration')->nullable()->comment('Obligations déclaratives');
            $table->integer('delai_paiement_jours')->nullable()->comment('Délai de paiement après déclaration');

            // État
            $table->boolean('actif')->default(true)->comment('Régime actif');

            $table->timestamps();
            $table->softDeletes();

            // Index
            $table->index('code_regime');
            $table->index('actif');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('regimes_tva');
    }
};
