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
        Schema::create('avoir_imputations', function (Blueprint $table) {
            $table->id();
            
            // Relations
            $table->foreignId('avoir_id')
                  ->constrained('factures')
                  ->onDelete('cascade')
                  ->comment('Avoir (facture de type avoir)');
            
            $table->foreignId('facture_id')
                  ->constrained('factures')
                  ->onDelete('cascade')
                  ->comment('Facture sur laquelle imputer l\'avoir');
            
            // Montant et date
            $table->decimal('montant_impute', 20, 2)
                  ->comment('Montant de cet avoir imputé sur cette facture');
            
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
            $table->unique(['avoir_id', 'facture_id'], 'unique_avoir_facture');
            $table->index('avoir_id');
            $table->index('facture_id');
            $table->index('date_imputation');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('avoir_imputations');
    }
};
