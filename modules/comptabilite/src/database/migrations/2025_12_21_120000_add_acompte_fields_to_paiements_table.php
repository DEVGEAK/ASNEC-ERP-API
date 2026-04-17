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
        Schema::table('paiements', function (Blueprint $table) {
            // Type de paiement
            $table->enum('type_paiement', ['paiement_facture', 'acompte', 'avance'])
                  ->default('paiement_facture')
                  ->after('type')
                  ->comment('Type : paiement facture, acompte sur commande, avance générale');
            
            // Lien avec commande
            $table->unsignedBigInteger('commande_id')
                  ->nullable()
                  ->after('facture_id')
                  ->comment('Commande associée si acompte sur commande');
            
            // Montants pour suivi imputation
            $table->decimal('montant_impute', 20, 2)
                  ->default(0.00)
                  ->after('montant')
                  ->comment('Montant déjà imputé sur des factures');
            
            $table->decimal('montant_restant', 20, 2)
                  ->default(0.00)
                  ->after('montant_impute')
                  ->comment('Montant restant disponible pour imputation');
            
            // Contrainte FK
            $table->foreign('commande_id')
                  ->references('id')
                  ->on('commandes')
                  ->onDelete('set null');
            
            // Index
            $table->index('type_paiement');
            $table->index('montant_restant');
            $table->index(['type_paiement', 'montant_restant'], 'idx_acomptes_disponibles');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('paiements', function (Blueprint $table) {
            $table->dropForeign(['commande_id']);
            $table->dropIndex('paiements_type_paiement_index');
            $table->dropIndex('paiements_montant_restant_index');
            $table->dropIndex('idx_acomptes_disponibles');
            
            $table->dropColumn([
                'type_paiement',
                'commande_id',
                'montant_impute',
                'montant_restant'
            ]);
        });
    }
};
