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
        Schema::create('paiement_prestation', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('paiement_id')->nullable();
            $table->unsignedBigInteger('prestation_id')->nullable();
            $table->integer('qte')->default(0);
            $table->decimal('montant_paye', 20, 2)->default(0);
            $table->unsignedBigInteger("created_by")->nullable();
            $table->unsignedBigInteger("updated_by")->nullable();
            $table->unsignedBigInteger("deleted_by")->nullable();
            $table->timestamps();
            $table->softDeletes();

            // Clés étrangères
            $table->foreign('paiement_id')->references('id')->on('paiements')->cascadeOnDelete();
            $table->foreign('prestation_id')->references('id')->on('prestations')->cascadeOnDelete();
            $table->foreign('created_by')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('updated_by')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('deleted_by')->references('id')->on('users')->cascadeOnDelete();

            // Index
            $table->index('paiement_id');
            $table->index('prestation_id');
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

