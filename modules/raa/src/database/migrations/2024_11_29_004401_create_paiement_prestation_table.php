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
        Schema::create('paiement_prestation', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('paiement_id')->nullable();
            $table->unsignedBigInteger('prestation_id')->nullable();
            $table->integer('quantity');
            $table->double("montant_paye")->default(0);
            $table->foreign('paiement_id')->references('id')->on('paiements')->cascadeOnDelete();
            $table->foreign('prestation_id')->references('id')->on('prestations')->cascadeOnDelete();
            $table->unsignedBigInteger("created_by")->nullable();
            $table->unsignedBigInteger("updated_by")->nullable();
            $table->unsignedBigInteger("deleted_by")->nullable();
            $table->foreign('created_by')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('updated_by')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('deleted_by')->references('id')->on('users')->cascadeOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('paiement_prestation');
    }
};
