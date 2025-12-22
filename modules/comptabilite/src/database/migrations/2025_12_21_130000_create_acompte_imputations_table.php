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
        Schema::create('acompte_imputations', function (Blueprint $table) {
            $table->id();
            
            // Relations
            $table->unsignedBigInteger('paiement_id')
                  ->comment('Acompte (depuis table paiements)');
            
            $table->unsignedBigInteger('facture_id')
                  ->comment('Facture sur laquelle imputer');
            
            // Montant et date
            $table->decimal('montant_impute', 20, 2)
                  ->comment('Montant de cet acompte imputé sur cette facture');
            
            $table->date('date_imputation')
                  ->comment('Date d\'imputation');
            
            // Écriture comptable générée
            $table->unsignedBigInteger('ecriture_comptable_id')
                  ->nullable()
                  ->comment('Écriture comptable d\'imputation');
            
            // Audit
            $table->unsignedBigInteger('impute_par')
                  ->nullable()
                  ->comment('Utilisateur ayant effectué l\'imputation');
            
            $table->text('notes')->nullable();
            
            $table->timestamps();
            
            // Contraintes
            $table->foreign('paiement_id')
                  ->references('id')
                  ->on('paiements')
                  ->onDelete('cascade');
            
            $table->foreign('facture_id')
                  ->references('id')
                  ->on('factures')
                  ->onDelete('cascade');
            
            $table->foreign('ecriture_comptable_id')
                  ->references('id')
                  ->on('ecritures_comptables')
                  ->onDelete('set null');
            
            $table->foreign('impute_par')
                  ->references('id')
                  ->on('users')
                  ->onDelete('set null');
            
            // Index
            $table->unique(['paiement_id', 'facture_id'], 'unique_paiement_facture');
            $table->index('paiement_id');
            $table->index('facture_id');
            $table->index('date_imputation');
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
