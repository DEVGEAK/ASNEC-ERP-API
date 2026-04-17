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
        Schema::create('caisses', function (Blueprint $table) {
            $table->id();
            
            // Identifiant unique
            $table->string('identifiant', 50)->unique()->comment('Identifiant unique');
            
            // Références
            $table->foreignId('entreprise_id')->constrained('entreprises')->onDelete('cascade')->comment('Référence vers l\'entreprise (société)');
            
            // Informations de base
            $table->string('code_caisse', 20)->unique()->comment('Code court (CAI_PRIN, CAI_PNR)');
            $table->string('libelle_caisse', 100)->comment('Nom de la caisse');
            $table->enum('type_caisse', ['principale', 'secondaire', 'petite_caisse'])->default('secondaire')->comment('Type de caisse');
            $table->string('localisation', 100)->nullable()->comment('Brazzaville, Pointe-Noire, etc.');
            
            // Références comptables
            $table->foreignId('compte_comptable_id')->constrained('plan_comptable')->onDelete('restrict')->comment('Compte 571000 dans plan comptable');
            $table->foreignId('journal_id')->nullable()->constrained('journaux_comptables')->onDelete('set null')->comment('Journal de caisse associé');
            $table->foreignId('devise_id')->constrained('devises')->onDelete('restrict')->comment('Devise de la caisse');
            
            // Informations financières
            $table->decimal('solde_initial', 15, 2)->default(0)->comment('Solde à l\'ouverture');
            $table->decimal('plafond_maximum', 15, 2)->nullable()->comment('Montant max autorisé');
            
            // Responsable
            $table->foreignId('responsable_id')->nullable()->constrained('users')->onDelete('set null')->comment('Utilisateur responsable');
            
            // Paramètres
            $table->boolean('necessite_justificatif')->default(true)->comment('Pièce justificative obligatoire');
            $table->boolean('inventaire_obligatoire')->default(false)->comment('Inventaire périodique obligatoire');
            $table->enum('frequence_inventaire', ['quotidien', 'hebdomadaire', 'mensuel'])->nullable()->comment('Fréquence de l\'inventaire');
            $table->date('dernier_inventaire')->nullable()->comment('Date dernier inventaire');
            
            // Statut
            $table->boolean('est_active')->default(true)->comment('Caisse active');
            
            // Notes
            $table->text('notes')->nullable()->comment('Notes et commentaires');
            
            // Métadonnées
            $table->datetime('date_creation')->useCurrent()->comment('Date de création');
            $table->foreignId('cree_par')->nullable()->constrained('users')->onDelete('set null')->comment('Utilisateur créateur');
            $table->timestamps();
            $table->softDeletes();
            
            // Index
            $table->index('code_caisse');
            $table->index('entreprise_id');
            $table->index('type_caisse');
            $table->index('est_active');
            $table->index('responsable_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('caisses');
    }
};

