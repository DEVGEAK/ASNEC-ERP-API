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
        Schema::create('reduction_prestation', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('reduction_id')->nullable();
            $table->unsignedBigInteger('prestation_id')->nullable();
            $table->enum('status', ['en attente',
                'approuvée','refusée'])->default('en attente');
            $table->dateTime('date_approuve')->nullable();
            $table->dateTime('date_refus')->nullable();
            $table->double("montant_reduction")->nullable();
            $table->string("motif_refus")->nullable();
            $table->string("motif_acceptation")->nullable();

            $table->unsignedBigInteger('refused_by')->nullable();
            $table->unsignedBigInteger('approuved_by')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();

            $table->foreign('reduction_id')->references('id')->on('reductions');
            $table->foreign('prestation_id')->references('id')->on('prestations');
            $table->foreign('refused_by')->references('id')->on('users');
            $table->foreign('approuved_by')->references('id')->on('users');
            $table->foreign('created_by')->references('id')->on('users');
            $table->foreign('updated_by')->references('id')->on('users');

            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reduction_prestations');
    }
};
