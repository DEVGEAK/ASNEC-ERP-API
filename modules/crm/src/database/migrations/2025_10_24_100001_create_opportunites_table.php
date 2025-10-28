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
        // Vérifier si la table existe déjà (créée par une migration plus ancienne)
        if (Schema::hasTable('opportunites')) {
            return;
        }

        Schema::create('opportunites', function (Blueprint $table) {
            $table->id();
            $table->string('code_opportunite', 50)->unique()->comment('Format: OPP-2025-00123');
            $table->string('nom_opportunite')->comment('Titre descriptif de l\'affaire');
            $table->foreignId('lead_id')->nullable()->constrained('leads')->nullOnDelete()->comment('Lien vers le lead d\'origine');
            $table->foreignId('tiers_id')->nullable()->constrained('tiers')->nullOnDelete()->comment('Client/Entreprise concerné');
            $table->enum('type_opportunite', ['Nouveau client', 'Upsell', 'Renouvellement', 'Cross-sell'])->default('Nouveau client');
            $table->dateTime('date_creation')->useCurrent();
            $table->date('date_cloture_prevue')->comment('Date signature estimée');
            $table->date('date_cloture_reelle')->nullable()->comment('Date réelle de gain/perte');
            $table->enum('etape_pipeline', ['QUALIFIE', 'PROPOSITION', 'NEGOCIATION', 'GAGNE', 'PERDU', 'STANDBY'])->default('QUALIFIE');
            $table->decimal('probabilite', 5, 2)->default(25.00)->comment('Probabilité de gain en %');
            $table->decimal('montant_previsionnel', 15, 2)->comment('Montant estimé HT');
            $table->decimal('montant_final', 15, 2)->nullable()->comment('Montant réel signé');
            $table->enum('priorite', ['Critique', 'Haute', 'Moyenne', 'Basse'])->default('Moyenne');
            $table->integer('score_priorite')->default(50)->comment('Score calculé 0-100');
            $table->string('motif_perte')->nullable()->comment('Raison si perdu');
            $table->foreignId('competitor_choisi_id')->nullable()->constrained('competitors')->nullOnDelete()->comment('Concurrent si perdu');
            $table->string('prochaine_action')->nullable()->comment('Prochaine étape à effectuer');
            $table->date('date_prochaine_action')->nullable()->comment('Date de la prochaine action');
            $table->boolean('budget_confirme')->default(false);
            $table->text('description')->nullable()->comment('Description détaillée de l\'opportunité');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('opportunites');
    }
};

