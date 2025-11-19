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
        Schema::create('factures', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('reception_id')->nullable();
            $table->unsignedBigInteger('patient_id')->nullable();
            // Champs CRM
            $table->unsignedBigInteger('opportunite_id')->nullable();
            $table->unsignedBigInteger('tiers_id')->nullable();
            $table->unsignedBigInteger('lead_id')->nullable();
            $table->date('date_proposition')->nullable();
            $table->integer('duree_validite')->nullable()->comment('Durée de validité en jours');
            $table->foreignId('mode_reglement_id')->nullable()->constrained('modes_reglement')->nullOnDelete();
            $table->date('date_expedition')->nullable();
            $table->date('date_livraison')->nullable();
            $table->text('note_public')->nullable();
            $table->text('note_privee')->nullable();
            $table->string('titre')->nullable();
            $table->string('code')->nullable()->unique()->after('titre');
            $table->double("montant_total")->nullable();
            $table->double("montant_a_payer")->nullable();
            $table->double("montant_paye")->nullable();
            $table->double("montant_reduction")->nullable();
            $table->double("montant_restant")->nullable();
            $table->double("part_assureur")->nullable();
            $table->double("part_client")->nullable();
            $table->double("taux_assurance")->nullable();
            $table->unsignedBigInteger("created_by")->nullable();
            $table->unsignedBigInteger("updated_by")->nullable();
            $table->enum("status", ["en attente", "payée","partielle", "a rembourse","validee", "annulee","commandee","envoyee", "devis_valide","facture_valide","facture_envoyee"])->default("en attente");
            $table->enum("type", ["proforma", "facture"])->default("proforma");
            $table->enum("taux_applicable", ["taux global", "taux partiel", "standard"])->default("standard");

            $table->foreign('reception_id')->references('id')->on('receptions')->cascadeOnDelete();
            $table->foreign('patient_id')->references('id')->on('patients')->cascadeOnDelete();
            
            // Clés étrangères CRM (les tables CRM doivent être créées avant cette migration)
            $table->foreign('opportunite_id')->references('id')->on('opportunites')->nullOnDelete();
            $table->foreign('tiers_id')->references('id')->on('tiers')->nullOnDelete();
            $table->foreign('lead_id')->references('id')->on('leads')->nullOnDelete();
            
            // Index pour améliorer les performances
            $table->index('opportunite_id');
            $table->index('tiers_id');
            $table->index('lead_id');
            
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('factures');
    }
};

