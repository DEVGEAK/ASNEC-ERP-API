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
        Schema::create('acompte_imputations', function (Blueprint $table) {
            $table->id();
            
            // Relations
            $table->foreignId('paiement_id')
                  ->constrained('paiements')
                  ->onDelete('cascade')
                  ->comment('Acompte (depuis table paiements)');
            
            $table->foreignId('facture_id')
                  ->constrained('factures')
                  ->onDelete('cascade')
                  ->comment('Facture sur laquelle imputer');
            
            // Montant et date
            $table->decimal('montant_impute', 20, 2)
                  ->comment('Montant de cet acompte imputé sur cette facture');
            
            $table->date('date_imputation')
                  ->comment('Date d\'imputation');
            
            // Écriture comptable générée
            $table->foreignId('ecriture_comptable_id')
                  ->nullable()
                  ->constrained('ecritures_comptables')
                  ->onDelete('set null')
                  ->comment('Écriture comptable d\'imputation');
            
            // Audit
            $table->foreignId('impute_par')
                  ->nullable()
                  ->constrained('users')
                  ->onDelete('set null')
                  ->comment('Utilisateur ayant effectué l\'imputation');
            
            $table->text('notes')->nullable();
            
            $table->timestamps();
            
            // Index
            $table->unique(['paiement_id', 'facture_id'], 'unique_paiement_facture');
            $table->index('paiement_id');
            $table->index('facture_id');
            $table->index('date_imputation');
            $table->index(['paiement_id', 'montant_impute']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('acompte_imputations');
    }
};
