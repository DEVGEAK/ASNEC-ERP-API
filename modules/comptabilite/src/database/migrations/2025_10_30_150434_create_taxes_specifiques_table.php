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
        Schema::create('taxes_specifiques', function (Blueprint $table) {
            $table->id();
            $table->string('identifiant', 50)->unique()->comment('Identifiant unique');

            // Références
            $table->foreignId('entreprise_id')->constrained('entreprises')->onDelete('cascade')->comment('Référence vers l\'entreprise');

            // Informations de base
            $table->string('code_taxe', 20)->comment('IS, IRPP, TAXE_FORMATION, etc.');
            $table->string('libelle_taxe', 100)->comment('Nom de la taxe');
            $table->enum('type_taxe', ['impot_benefice', 'taxe_locale', 'cotisation', 'autre'])->comment('Type de taxe');

            // Calcul
            $table->enum('base_calcul', ['resultat_fiscal', 'ca', 'masse_salariale', 'autre'])->comment('Base de calcul');
            $table->decimal('taux_pourcentage', 5, 2)->nullable()->comment('Taux si fixe (30% pour IS)');
            $table->decimal('montant_forfaitaire', 15, 2)->nullable()->comment('Montant fixe si applicable');

            // Comptes comptables
            $table->unsignedBigInteger('compte_charge_id')->nullable()->comment('Compte de charge');
            $table->unsignedBigInteger('compte_dette_id')->nullable()->comment('Compte de dette fiscale');

            // Périodicité
            $table->enum('periodicite', ['mensuelle', 'trimestrielle', 'annuelle'])->comment('Périodicité');
            $table->string('date_echeance_type', 50)->nullable()->comment('Règle de calcul échéance');

            // Paramètres
            $table->boolean('deductible')->default(false)->comment('Déductible fiscalement');
            $table->boolean('actif')->default(true)->comment('Taxe active');

            // Audit
            $table->datetime('date_creation')->useCurrent()->comment('Date de création');
            $table->foreignId('cree_par')->nullable()->constrained('users')->onDelete('set null')->comment('Utilisateur créateur');
            $table->datetime('date_modification')->nullable()->comment('Date de modification');
            $table->foreignId('modifie_par')->nullable()->constrained('users')->onDelete('set null')->comment('Utilisateur modificateur');

            $table->timestamps();
            $table->softDeletes();

            // Index
            $table->unique(['code_taxe', 'entreprise_id']);
            $table->index('entreprise_id');
            $table->index('type_taxe');
            $table->index('actif');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('taxes_specifiques');
    }
};
