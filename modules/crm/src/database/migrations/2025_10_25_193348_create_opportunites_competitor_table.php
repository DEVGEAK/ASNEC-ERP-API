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
        Schema::create('opportunites_competitor', function (Blueprint $table) {
            $table->id();
            $table->foreignId('opportunite_id')->constrained('opportunites')->cascadeOnDelete()->comment('Opportunité concernée');
            $table->foreignId('competitor_id')->constrained('competitors')->cascadeOnDelete()->comment('Concurrent identifié');
            $table->date('date_identification')->useCurrent()->comment('Quand le concurrent a été détecté');
            $table->enum('phase_identification', ['Qualification', 'Proposition', 'Négociation'])->comment('Phase où le concurrent a été détecté');
            $table->enum('niveau_menace', ['Faible', 'Moyen', 'Élevé'])->default('Moyen');
            $table->decimal('prix_concurrent', 15, 2)->nullable()->comment('Prix proposé par le concurrent (si connu)');
            $table->text('avantages_concurrent')->nullable()->comment('Ce que le concurrent offre de mieux');
            $table->text('nos_avantages')->nullable()->comment('Nos arguments différenciants');
            $table->enum('statut', ['En compétition', 'Éliminé', 'Vainqueur', 'Inconnu'])->default('En compétition');
            $table->text('notes')->nullable()->comment('Notes spécifiques à cette compétition');
            $table->timestamps();
            
            // Index pour optimiser les recherches
            $table->index(['opportunite_id', 'competitor_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('opportunites_competitor');
    }
};
