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
        Schema::create('comptes_bancaires', function (Blueprint $table) {
            $table->id();
            
            // Identifiant unique
            $table->string('identifiant', 50)->unique()->comment('Identifiant unique');
            
            // Références
            $table->foreignId('entreprise_id')->constrained('entreprises')->onDelete('cascade')->comment('Référence vers l\'entreprise (société)');
            $table->foreignId('banque_id')->constrained('banques')->onDelete('restrict')->comment('Référence vers la banque');
            
            // Informations de base
            $table->string('libelle_compte', 150)->comment('Libellé du compte (ex: Compte principal)');
            $table->string('numero_compte', 50)->comment('Numéro de compte bancaire');
            $table->string('cle_rib', 2)->nullable()->comment('Clé RIB');
            $table->string('iban', 34)->nullable()->comment('IBAN (si applicable)');
            
            // Informations agence
            $table->string('code_swift_agence', 11)->nullable()->comment('Code SWIFT de l\'agence');
            $table->string('agence', 100)->nullable()->comment('Nom de l\'agence');
            $table->text('adresse_agence')->nullable()->comment('Adresse de l\'agence');
            
            // Références comptables
            $table->foreignId('devise_id')->constrained('devises')->onDelete('restrict')->comment('Devise du compte');
            $table->foreignId('compte_comptable_id')->constrained('plan_comptable')->onDelete('restrict')->comment('Compte 512000 dans plan comptable');
            $table->foreignId('journal_id')->nullable()->constrained('journaux_comptables')->onDelete('set null')->comment('Journal bancaire associé');
            
            // Type de compte
            $table->enum('type_compte', ['courant', 'epargne', 'depot_termes'])->default('courant')->comment('Type de compte');
            
            // Informations financières
            $table->decimal('solde_initial', 15, 2)->default(0)->comment('Solde à l\'ouverture');
            $table->date('date_ouverture')->comment('Date d\'ouverture du compte');
            $table->date('date_cloture')->nullable()->comment('Date de clôture (si clôturé)');
            
            // Paramètres du compte
            $table->boolean('est_compte_principal')->default(false)->comment('Compte principal de la société');
            $table->boolean('autoriser_decouvert')->default(false)->comment('Découvert autorisé');
            $table->decimal('montant_decouvert_autorise', 15, 2)->nullable()->default(0)->comment('Montant du découvert');
            $table->decimal('taux_agios', 5, 2)->nullable()->comment('Taux d\'agios si découvert');
            
            // Synchronisation bancaire
            $table->boolean('synchronisation_bancaire')->default(false)->comment('Sync auto des relevés');
            $table->date('dernier_rapprochement')->nullable()->comment('Date dernier rapprochement');
            
            // Statut
            $table->boolean('est_actif')->default(true)->comment('Compte actif');
            
            // Notes
            $table->text('notes')->nullable()->comment('Notes et commentaires');
            
            // Audit
            $table->datetime('date_creation')->useCurrent()->comment('Date de création');
            $table->foreignId('cree_par')->nullable()->constrained('users')->onDelete('set null')->comment('Utilisateur créateur');
            
            $table->timestamps();
            $table->softDeletes();
            
            // Index
            $table->index('entreprise_id');
            $table->index('banque_id');
            $table->index('devise_id');
            $table->index('compte_comptable_id');
            $table->index('est_actif');
            $table->index('est_compte_principal');
            $table->index('type_compte');
            $table->index('numero_compte');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('comptes_bancaires');
    }
};
