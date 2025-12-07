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
        Schema::create('ecritures_comptables', function (Blueprint $table) {
            $table->id();
            
            // Identifiant unique
            $table->string('identifiant', 50)->unique()->comment('Identifiant unique de l\'écriture');
            
            // Références principales
            $table->foreignId('entreprise_id')->constrained('entreprises')->onDelete('cascade')->comment('Entreprise concernée');
            $table->foreignId('journal_id')->constrained('journaux_comptables')->onDelete('restrict')->comment('Journal comptable');
            $table->foreignId('exercice_id')->nullable()->constrained('exercices_comptables')->onDelete('set null')->comment('Exercice comptable');
            $table->unsignedBigInteger('facture_id')->nullable()->comment('Facture associée (si générée depuis une facture)');
            
            // Informations de base
            $table->string('numero_piece', 50)->comment('Numéro de pièce');
            $table->date('date_comptable')->comment('Date comptable');
            $table->date('date_piece')->nullable()->comment('Date de la pièce justificative');
            $table->string('libelle', 255)->comment('Libellé de l\'écriture');
            
            // Statut et validation
            $table->enum('statut', ['brouillon', 'validee', 'pointage', 'annulee'])->default('brouillon')->comment('Statut de l\'écriture');
            $table->boolean('est_equilibree')->default(false)->comment('Écriture équilibrée (débit = crédit)');
            
            // Pièce justificative
            $table->string('piece_justificative', 255)->nullable()->comment('Référence pièce justificative');
            $table->string('type_piece', 50)->nullable()->comment('Type de pièce (facture, note, etc.)');
            
            // Totaux
            $table->decimal('total_debit', 15, 2)->default(0)->comment('Total débit');
            $table->decimal('total_credit', 15, 2)->default(0)->comment('Total crédit');
            $table->decimal('ecart', 15, 2)->default(0)->comment('Écart (devrait être 0 si équilibrée)');
            
            // Validation
            $table->foreignId('validee_par')->nullable()->constrained('users')->onDelete('set null')->comment('Utilisateur ayant validé');
            $table->dateTime('date_validation')->nullable()->comment('Date de validation');
            
            // Pointage
            $table->foreignId('pointage_par')->nullable()->constrained('users')->onDelete('set null')->comment('Utilisateur ayant pointé');
            $table->dateTime('date_pointage')->nullable()->comment('Date de pointage');
            
            // Notes et commentaires
            $table->text('notes')->nullable()->comment('Notes et commentaires');
            
            // Métadonnées
            $table->datetime('date_creation')->useCurrent()->comment('Date de création');
            $table->foreignId('cree_par')->nullable()->constrained('users')->onDelete('set null')->comment('Utilisateur créateur');
            
            $table->timestamps();
            $table->softDeletes();
            
            // Index
            $table->index('entreprise_id');
            $table->index('journal_id');
            $table->index('exercice_id');
            $table->index('facture_id');
            $table->index('date_comptable');
            $table->index('numero_piece');
            $table->index('statut');
            $table->index('est_equilibree');
        });
        
        // Foreign key pour facture_id (ajoutée conditionnellement si la table factures existe)
        if (Schema::hasTable('factures')) {
            Schema::table('ecritures_comptables', function (Blueprint $table) {
                try {
                    $table->foreign('facture_id')->references('id')->on('factures')->onDelete('set null');
                } catch (\Exception $e) {
                    // Ignorer si la clé existe déjà
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ecritures_comptables');
    }
};

