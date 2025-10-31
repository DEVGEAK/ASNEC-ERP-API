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
        Schema::create('mouvements_caisse', function (Blueprint $table) {
            $table->id();
            
            // Identifiant unique
            $table->string('identifiant', 50)->unique()->comment('Identifiant unique');
            
            // Références
            $table->foreignId('caisse_id')->constrained('caisses')->onDelete('restrict')->comment('Caisse concernée');
            
            // Dates
            $table->date('date_operation')->comment('Date de l\'opération');
            $table->time('heure_operation')->comment('Heure de l\'opération');
            
            // Type d'opération
            $table->enum('type_operation', ['entree', 'sortie', 'alimentation', 'reversement'])->comment('Type d\'opération');
            
            // Informations de base
            $table->string('libelle', 255)->comment('Libellé du mouvement');
            
            // Montants
            $table->decimal('montant', 15, 2)->comment('Montant');
            $table->enum('sens', ['ENTREE', 'SORTIE'])->comment('Sens de l\'opération');
            $table->decimal('solde_apres', 15, 2)->comment('Solde après opération');
            
            // Informations supplémentaires
            $table->string('categorie_depense', 100)->nullable()->comment('Catégorie (fournitures, transport, etc.)');
            $table->string('piece_justificative', 255)->nullable()->comment('Chemin vers justificatif scanné');
            $table->string('numero_piece', 50)->nullable()->comment('Numéro facture/reçu');
            
            // Références optionnelles
            $table->foreignId('tiers_id')->nullable()->constrained('tiers')->onDelete('set null')->comment('Bénéficiaire/Payeur');
            $table->foreignId('ecriture_comptable_id')->nullable()->constrained('ecritures_comptables')->onDelete('set null')->comment('Écriture comptable liée');
            
            // Validation
            $table->foreignId('saisi_par')->constrained('users')->onDelete('restrict')->comment('Utilisateur ayant saisi');
            $table->foreignId('valide_par')->nullable()->constrained('users')->onDelete('set null')->comment('Utilisateur validateur');
            
            // Statut
            $table->enum('statut', ['brouillon', 'validee', 'annulee'])->default('brouillon')->comment('Statut du mouvement');
            
            // Notes
            $table->text('notes')->nullable()->comment('Notes');
            
            // Métadonnées
            $table->datetime('date_creation')->useCurrent()->comment('Date de création');
            $table->timestamps();
            $table->softDeletes();
            
            // Index
            $table->index('caisse_id');
            $table->index('date_operation');
            $table->index('type_operation');
            $table->index('sens');
            $table->index('statut');
            $table->index('tiers_id');
            $table->index('saisi_par');
            $table->index('valide_par');
            $table->index('ecriture_comptable_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('mouvements_caisse');
    }
};

