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
        Schema::create('mouvements_bancaires', function (Blueprint $table) {
            $table->id();
            
            // Identifiant unique
            $table->string('identifiant', 50)->unique()->comment('Identifiant unique');
            
            // Références
            $table->foreignId('compte_bancaire_id')->constrained('comptes_bancaires')->onDelete('restrict')->comment('Compte bancaire concerné');
            
            // Dates
            $table->date('date_operation')->comment('Date de l\'opération');
            $table->date('date_valeur')->comment('Date de valeur');
            
            // Type d'opération
            $table->enum('type_operation', ['debit', 'credit', 'virement'])->comment('Type d\'opération');
            
            // Informations de base
            $table->string('libelle', 255)->comment('Libellé du mouvement');
            $table->string('reference_bancaire', 100)->nullable()->comment('Référence banque');
            
            // Montants
            $table->decimal('montant', 15, 2)->comment('Montant de l\'opération');
            $table->enum('sens', ['DEBIT', 'CREDIT'])->comment('Sens de l\'opération');
            $table->decimal('solde_apres', 15, 2)->nullable()->comment('Solde après opération');
            
            // Références optionnelles
            $table->foreignId('moyen_paiement_id')->nullable()->constrained('modes_reglement')->onDelete('set null')->comment('Moyen de paiement');
            $table->foreignId('tiers_id')->nullable()->constrained('tiers')->onDelete('set null')->comment('Client/Fournisseur concerné');
            $table->foreignId('ecriture_comptable_id')->nullable()->constrained('ecritures_comptables')->onDelete('set null')->comment('Écriture comptable liée');
            
            // Rapprochement
            $table->boolean('est_rapproche')->default(false)->comment('Rapproché ou non');
            $table->date('date_rapprochement')->nullable()->comment('Date du rapprochement');
            $table->foreignId('rapproche_par')->nullable()->constrained('users')->onDelete('set null')->comment('Utilisateur ayant rapproché');
            
            // Relevé bancaire
            $table->foreignId('releve_bancaire_id')->nullable()->constrained('releves_bancaires')->onDelete('set null')->comment('Relevé bancaire d\'origine');
            
            // Notes
            $table->text('notes')->nullable()->comment('Notes');
            
            // Métadonnées
            $table->datetime('date_import')->nullable()->comment('Date d\'import auto');
            $table->datetime('date_creation')->useCurrent()->comment('Date de création');
            $table->timestamps();
            $table->softDeletes();
            
            // Index
            $table->index('compte_bancaire_id');
            $table->index('date_operation');
            $table->index('date_valeur');
            $table->index('type_operation');
            $table->index('sens');
            $table->index('est_rapproche');
            $table->index('tiers_id');
            $table->index('ecriture_comptable_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('mouvements_bancaires');
    }
};

