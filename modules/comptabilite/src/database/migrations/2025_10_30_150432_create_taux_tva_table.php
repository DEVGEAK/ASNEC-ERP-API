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
        Schema::create('taux_tva', function (Blueprint $table) {
            $table->id();
            $table->string('identifiant', 50)->unique()->comment('Identifiant unique du taux');

            // Références
            $table->foreignId('entreprise_id')->constrained('entreprises')->onDelete('cascade')->comment('Référence vers l\'entreprise');

            // Informations de base
            $table->string('code', 20)->comment('Code court (TVA18, TVA0, etc.)');
            $table->string('libelle', 100)->comment('Libellé du taux');
            $table->decimal('taux_pourcentage', 10, 4)->comment('Taux en pourcentage (18.00, 19.25)');

            // Comptes comptables (références au plan comptable du module budget)
            $table->unsignedBigInteger('compte_tva_collectee_id')->nullable()->comment('Compte 443100 - TVA collectée');
            $table->unsignedBigInteger('compte_tva_deductible_id')->nullable()->comment('Compte 445200 - TVA déductible');
            $table->unsignedBigInteger('compte_tva_a_decaisser_id')->nullable()->comment('Compte 445100 - TVA à décaisser');

            // Classification
            $table->enum('type_tva', ['standard', 'reduit', 'exonere', 'hors_champ'])->comment('Type de TVA');
            $table->enum('nature_tva', ['collectee', 'deductible', 'neutre'])->default('collectee')->comment('Nature de la TVA');

            $table->text('description')->nullable()->comment('Description détaillée');

            // Période de validité
            $table->date('date_debut_validite')->comment('Date de début d\'application');
            $table->date('date_fin_validite')->nullable()->comment('Date de fin (NULL si toujours valide)');

            // Paramètres
            $table->boolean('par_defaut')->default(false)->comment('Taux par défaut');
            $table->boolean('actif')->default(true)->comment('Taux actif ou non');
            $table->integer('ordre_affichage')->default(0)->comment('Ordre d\'affichage');

            // Audit
            $table->datetime('date_creation')->useCurrent()->comment('Date de création');
            $table->foreignId('cree_par')->nullable()->constrained('users')->onDelete('set null')->comment('Utilisateur créateur');
            $table->datetime('date_modification')->nullable()->comment('Date de modification');
            $table->foreignId('modifie_par')->nullable()->constrained('users')->onDelete('set null')->comment('Utilisateur modificateur');

            $table->timestamps();
            $table->softDeletes();

            // Contraintes et index
            $table->unique(['code', 'entreprise_id']);
            $table->index('entreprise_id');
            $table->index('actif');
            $table->index('type_tva');
            $table->index(['date_debut_validite', 'date_fin_validite']);
            $table->index('par_defaut');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('taux_tva');
    }
};
