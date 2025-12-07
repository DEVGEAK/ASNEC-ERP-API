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
        if (!Schema::hasTable('facture_prestations')) {
            Schema::create('facture_prestations', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('facture_id');
                $table->unsignedBigInteger('prestation_id');
                $table->integer('quantity');
                $table->double('taux_applicable')->nullable();
                $table->text('contenu')->nullable();
                $table->double('montant_prestation')->default(0);
                $table->foreign('facture_id')->references('id')->on('factures')->cascadeOnDelete();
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
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('facture_prestations');
    }
};

