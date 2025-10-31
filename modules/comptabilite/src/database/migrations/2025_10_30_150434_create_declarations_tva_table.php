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
        Schema::create('declarations_tva', function (Blueprint $table) {
            $table->id();
            $table->string('identifiant', 50)->unique()->comment('Identifiant unique');
            $table->string('numero_declaration', 50)->unique()->comment('Numéro unique de déclaration');

            // Références
            $table->foreignId('entreprise_id')->constrained('entreprises')->onDelete('cascade')->comment('Référence vers l\'entreprise');
            $table->foreignId('exercice_id')->constrained('exercices_comptables')->onDelete('restrict')->comment('Exercice concerné');
            $table->foreignId('regime_tva_id')->constrained('regimes_tva')->onDelete('restrict')->comment('Régime TVA applicable');

            // Période
            $table->date('periode_debut')->comment('Début de la période');
            $table->date('periode_fin')->comment('Fin de la période');
            $table->enum('type_declaration', ['mensuelle', 'trimestrielle', 'annuelle', 'rectificative'])->comment('Type de déclaration');

            // Montants
            $table->decimal('tva_collectee', 15, 2)->default(0)->comment('Total TVA collectée');
            $table->decimal('tva_deductible', 15, 2)->default(0)->comment('Total TVA déductible');
            $table->decimal('tva_a_payer', 15, 2)->default(0)->comment('Solde TVA à payer');
            $table->decimal('credit_tva_anterieur', 15, 2)->default(0)->comment('Crédit reporté période précédente');
            $table->decimal('credit_tva_reporte', 15, 2)->default(0)->comment('Crédit reporté période suivante');

            // Workflow
            $table->enum('statut', ['brouillon', 'validee', 'teledeclaree', 'payee', 'annulee'])->default('brouillon')->comment('Statut de la déclaration');

            // Dates importantes
            $table->date('date_declaration')->nullable()->comment('Date de déclaration');
            $table->date('date_limite_depot')->comment('Date limite de dépôt');
            $table->date('date_limite_paiement')->comment('Date limite de paiement');
            $table->datetime('date_teledeclaration')->nullable()->comment('Date de télédéclaration');
            $table->date('date_paiement')->nullable()->comment('Date de paiement effectif');

            // Références externes
            $table->string('reference_teledeclaration', 100)->nullable()->comment('Numéro de télédéclaration');
            $table->string('fichier_declaration', 255)->nullable()->comment('Chemin du fichier PDF');

            // Paiement
            $table->string('mode_paiement', 50)->nullable()->comment('Virement, chèque, etc.');
            $table->string('reference_paiement', 100)->nullable()->comment('Référence du paiement');

            // Comptabilité
            $table->unsignedBigInteger('ecriture_comptable_id')->nullable()->comment('Écriture comptable associée');

            $table->text('commentaires')->nullable()->comment('Commentaires');

            // Audit
            $table->datetime('date_creation')->useCurrent()->comment('Date de création');
            $table->foreignId('preparee_par')->nullable()->constrained('users')->onDelete('set null')->comment('Utilisateur préparateur');
            $table->foreignId('validee_par')->nullable()->constrained('users')->onDelete('set null')->comment('Utilisateur validateur');
            $table->datetime('date_modification')->nullable()->comment('Date de modification');
            $table->foreignId('modifie_par')->nullable()->constrained('users')->onDelete('set null')->comment('Utilisateur modificateur');

            $table->timestamps();
            $table->softDeletes();

            // Index
            $table->index('entreprise_id');
            $table->index('exercice_id');
            $table->index('statut');
            $table->index(['periode_debut', 'periode_fin']);
            $table->index(['date_limite_depot', 'date_limite_paiement']);
            $table->index('numero_declaration');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('declarations_tva');
    }
};
