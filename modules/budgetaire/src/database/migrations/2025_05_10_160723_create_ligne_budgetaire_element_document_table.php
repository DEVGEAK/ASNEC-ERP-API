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
        Schema::create('ligne_budgt_el_document', function (Blueprint $table) {
            $table->id();
            $table->double("bugdet_prevu");
            $table->double("montant_mandate")->nullable();
            $table->double("budget_additionnel")->nullable();
            $table->double("montant_engage")->nullable(); // Somme déjà payée ou en cours de paiement
            $table->double("montant_paye")->nullable();
            $table->double("solde_disponible")->nullable(); // Reste à dépenser (montant_initial - montant_engagé)
            $table->unsignedBigInteger("element_document_id")->nullable();
            $table->unsignedBigInteger("ligne_budgetaire_id")->nullable();
            $table->unsignedBigInteger("initialisation_budget_id")->nullable();

            $table->foreign("element_document_id")
                ->references("id")->on("element_documents")->onDelete("cascade");
            $table->foreign("ligne_budgetaire_id")
                ->references("id")->on("ligne_budgetaires")->onDelete("cascade");
            $table->foreign("initialisation_budget_id")
                ->references("id")->on("initialisation_budgets")->onDelete("cascade");
            $table->timestamps();
            $table->softDeletes();
        });
    }
    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ligne_budgetaire_element_document');
    }
};
