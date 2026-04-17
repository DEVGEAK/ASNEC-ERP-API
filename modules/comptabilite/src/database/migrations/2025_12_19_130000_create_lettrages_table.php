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
        Schema::create('lettrages', function (Blueprint $table) {
            $table->id();
            
            // Identifiant unique de la lettre (ex: LET-2025-001)
            $table->string('numero_lettre', 50)->unique()->comment('Numéro unique de la lettre de lettrage');
            
            // Références principales
            $table->unsignedBigInteger('entreprise_id')->comment('Entreprise concernée par le lettrage');
            $table->unsignedBigInteger('tiers_id')->comment('Tiers (client ou fournisseur) concerné par le lettrage');
            $table->unsignedBigInteger('compte_comptable_id')->comment('Compte comptable concerné (ex: 411000 pour client, 401000 pour fournisseur)');
            
            // Type de lettrage (déduit du type de tiers)
            $table->enum('type', ['client', 'fournisseur'])->comment('Type de lettrage : client (débit facture vs crédit paiement) ou fournisseur (crédit facture vs débit paiement)');
            
            // Dates
            $table->date('date_lettrage')->comment('Date à laquelle le lettrage a été effectué');
            
            // Montants
            $table->decimal('montant_total', 20, 2)->default(0)->comment('Montant total lettré (doit être équilibré : débit = crédit)');
            $table->decimal('montant_debit', 20, 2)->default(0)->comment('Total des débits lettrés');
            $table->decimal('montant_credit', 20, 2)->default(0)->comment('Total des crédits lettrés');
            $table->decimal('solde', 15, 2)->default(0)->comment('Solde après lettrage (devrait être 0 si équilibré)');
            
            // Statut
            $table->enum('statut', ['brouillon', 'valide', 'annule'])->default('brouillon')->comment('Statut du lettrage');
            
            // Validation
            $table->unsignedBigInteger('valide_par')->nullable()->comment('Utilisateur ayant validé le lettrage');
            $table->dateTime('date_validation')->nullable()->comment('Date de validation du lettrage');
            
            // Notes
            $table->text('notes')->nullable()->comment('Notes et commentaires sur le lettrage');
            
            // Métadonnées
            $table->unsignedBigInteger('created_by')->nullable()->comment('Utilisateur ayant créé le lettrage');
            $table->unsignedBigInteger('updated_by')->nullable()->comment('Utilisateur ayant modifié le lettrage');
            $table->timestamps();
            $table->softDeletes();
            
            // Clés étrangères
            $table->foreign('entreprise_id')->references('id')->on('entreprises')->onDelete('cascade');
            $table->foreign('tiers_id')->references('id')->on('tiers')->onDelete('cascade');
            $table->foreign('compte_comptable_id')->references('id')->on('plan_comptable')->onDelete('restrict');
            $table->foreign('valide_par')->references('id')->on('users')->onDelete('set null');
            $table->foreign('created_by')->references('id')->on('users')->onDelete('set null');
            $table->foreign('updated_by')->references('id')->on('users')->onDelete('set null');
            
            // Index
            $table->index('numero_lettre');
            $table->index('entreprise_id');
            $table->index('tiers_id');
            $table->index('compte_comptable_id');
            $table->index('date_lettrage');
            $table->index('statut');
            $table->index('type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lettrages');
    }
};

