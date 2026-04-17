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
        Schema::create('account_account_type', function (Blueprint $table) {
            $table->id(); // Identifiant unique du type de compte
            $table->string('name'); // Nom du type (ex: "Actif", "Passif", "Charges")
            // Type comptable (enum)
            $table->enum('type', [
                'other',          // Autre : type générique pour comptes divers
                'receivable',     // Clients : comptes clients, lettrable
                'payable',        // Fournisseurs : comptes fournisseurs, lettrable
                'liquidity',      // Banque / Caisse : comptes de trésorerie
                'asset',          // Actif : comptes d'actifs (stocks, immobilisations)
                'liability',      // Passif : comptes de dettes ou engagements
                'equity',         // Capitaux propres : capital, réserves
                'income',         // Produits : ventes, autres produits
                'expense',        // Charges : achats, frais
                'off_balance',    // Hors bilan : engagements hors bilan
            ])->default('other');
            // Groupe interne pour états financiers (enum)
            $table->enum('internal_group', [
                'asset',          // Actif
                'liability',      // Passif
                'equity',         // Capitaux propres
                'income',         // Produits
                'expense',        // Charges
                'off_balance',    // Hors bilan
            ])->nullable();
            $table->boolean('include_initial_balance')->default(false)
                  ->comment('Indique si le compte peut avoir un solde d\'ouverture');
            // Méthode de clôture annuelle
            $table->enum('closing_type', [
                'none',           // Aucun traitement
                'balance',        // Reporter le solde vers l'exercice suivant
                'years_results',  // Transférer le solde au résultat de fin d'exercice
            ])->default('none');
            $table->text('note')->nullable()->comment('Notes internes');
            // Champs techniques pour traçabilité
            $table->unsignedBigInteger('create_uid')->nullable()->comment('Utilisateur créateur');
            $table->timestamp('create_date')->nullable()->comment('Date de création');
            $table->unsignedBigInteger('write_uid')->nullable()->comment('Utilisateur modificateur');
            $table->timestamp('write_date')->nullable()->comment('Date de dernière modification');
            $table->timestamps(); // created_at / updated_at
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('account_account_type');
    }
};

