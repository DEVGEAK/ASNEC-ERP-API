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
        Schema::create('taxes', function (Blueprint $table) {
            $table->id()->comment('Identifiant unique de la taxe');
            $table->foreignId('entreprise_id')->constrained('entreprises')->onDelete('cascade')->comment('Identifiant de l\'entreprise propriétaire de la taxe');
            $table->string('code_taxe')->comment('Code unique de la taxe (ex: TVA18, IS30, etc.)');
            $table->string('nom_taxe')->comment('Nom ou libellé de la taxe');
            $table->foreignId('type_taxe_id')->nullable()->constrained('type_taxes')->onDelete('set null')->comment('Identifiant du type de taxe (TVA, IS, etc.)');
            $table->foreignId('parent_id')->nullable()->constrained('taxes')->onDelete('set null')->comment('Identifiant de la taxe parente (pour les taxes enfants)');
            $table->decimal('taux', 5, 2)->comment('Taux applicable de la taxe en pourcentage (%)');
            $table->decimal('taux_applicable_parent', 5, 2)->nullable()->comment('Taux applicable sur la taxe parente (pour les taxes enfants)');
            $table->foreignId('compte_collecte_id')->nullable()->constrained('plan_comptable')->onDelete('set null')->comment('Compte comptable de collecte (pour les ventes) - FK vers plan_comptable');
            $table->foreignId('compte_deduction_id')->nullable()->constrained('plan_comptable')->onDelete('set null')->comment('Compte comptable de déduction (pour les achats) - FK vers plan_comptable');
            $table->foreignId('compte_refund_collecte_id')->nullable()->constrained('plan_comptable')->onDelete('set null')->comment('Compte comptable de collecte pour les avoirs/remboursements - FK vers plan_comptable');
            $table->enum('periodicite', ['MENSUELLE', 'TRIMESTRIELLE', 'ANNUELLE'])->default('MENSUELLE')->comment('Périodicité de déclaration de la taxe');
            $table->text('description')->nullable()->comment('Description détaillée de la taxe');
            $table->enum('statut', ['ACTIF', 'INACTIF'])->default('ACTIF')->comment('Statut de la taxe (ACTIF ou INACTIF)');
            $table->date('date_debut_validite')->nullable()->comment('Date de début de validité de la taxe');
            $table->date('date_fin_validite')->nullable()->comment('Date de fin de validité de la taxe');

            // Audit
            $table->unsignedBigInteger('created_by')->nullable()->comment('Identifiant de l\'utilisateur ayant créé la taxe');
            $table->unsignedBigInteger('updated_by')->nullable()->comment('Identifiant de l\'utilisateur ayant modifié la taxe');
            $table->unsignedBigInteger('deleted_by')->nullable()->comment('Identifiant de l\'utilisateur ayant supprimé la taxe');
            
            $table->timestamps();
            $table->softDeletes();

            // Index
            $table->index('entreprise_id');
            $table->index('type_taxe_id');
            $table->index('code_taxe');
            $table->index('statut');
            $table->index('compte_collecte_id');
            $table->index('compte_deduction_id');
            $table->index('compte_refund_collecte_id');
            $table->index('periodicite');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('taxes');
    }
};

