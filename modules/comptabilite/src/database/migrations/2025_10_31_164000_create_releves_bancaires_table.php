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
        Schema::create('releves_bancaires', function (Blueprint $table) {
            $table->id();
            
            // Identifiant unique
            $table->string('identifiant', 50)->unique()->comment('Identifiant unique du relevé');
            
            // Références principales
            $table->foreignId('compte_bancaire_id')->constrained('comptes_bancaires')->onDelete('cascade')->comment('Compte bancaire concerné');
            $table->foreignId('entreprise_id')->constrained('entreprises')->onDelete('cascade')->comment('Entreprise concernée');
            
            // Informations du relevé
            $table->string('numero_releve', 50)->nullable()->comment('Numéro du relevé bancaire');
            $table->date('date_debut')->comment('Date de début de la période du relevé');
            $table->date('date_fin')->comment('Date de fin de la période du relevé');
            $table->date('date_releve')->comment('Date du relevé');
            
            // Soldes
            $table->decimal('solde_initial', 15, 2)->default(0)->comment('Solde initial du relevé');
            $table->decimal('solde_final', 15, 2)->default(0)->comment('Solde final du relevé');
            $table->decimal('total_debits', 15, 2)->default(0)->comment('Total des débits');
            $table->decimal('total_credits', 15, 2)->default(0)->comment('Total des crédits');
            
            // Informations sur le relevé
            $table->integer('nombre_mouvements')->default(0)->comment('Nombre de mouvements dans le relevé');
            $table->boolean('est_importe')->default(false)->comment('Relevé importé automatiquement');
            $table->string('fichier_source', 255)->nullable()->comment('Nom du fichier source si importé');
            $table->string('format_import', 50)->nullable()->comment('Format du fichier importé (OFX, CSV, etc.)');
            
            // Statut
            $table->enum('statut', ['brouillon', 'valide', 'rapproche', 'annule'])->default('brouillon')->comment('Statut du relevé');
            $table->boolean('est_rapproche')->default(false)->comment('Relevé rapproché');
            $table->date('date_rapprochement')->nullable()->comment('Date du rapprochement');
            $table->foreignId('rapproche_par')->nullable()->constrained('users')->onDelete('set null')->comment('Utilisateur ayant rapproché');
            
            // Notes et commentaires
            $table->text('notes')->nullable()->comment('Notes et commentaires');
            
            // Métadonnées
            $table->datetime('date_import')->nullable()->comment('Date d\'import si importé');
            $table->datetime('date_creation')->useCurrent()->comment('Date de création');
            $table->foreignId('cree_par')->nullable()->constrained('users')->onDelete('set null')->comment('Utilisateur créateur');
            
            $table->timestamps();
            $table->softDeletes();
            
            // Index
            $table->index('compte_bancaire_id');
            $table->index('entreprise_id');
            $table->index('date_debut');
            $table->index('date_fin');
            $table->index('date_releve');
            $table->index('statut');
            $table->index('est_rapproche');
            $table->index('numero_releve');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('releves_bancaires');
    }
};

