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
            $table->enum("status", ["en attente", "payée", "partielle", "a rembourse"])->default("en attente");
            $table->enum("type", ["proforma", "facture"])->default("proforma");
            $table->enum("taux_applicable", ["taux global", "taux partiel", "standard"])->default("standard");

            $table->foreign('reception_id')->references('id')->on('receptions')->cascadeOnDelete();
            $table->foreign('patient_id')->references('id')->on('patients')->cascadeOnDelete();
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
