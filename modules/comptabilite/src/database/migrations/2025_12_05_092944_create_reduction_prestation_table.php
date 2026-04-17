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
        if (!Schema::hasTable('reduction_prestation')) {
            Schema::create('reduction_prestation', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('reduction_id')->nullable();
                $table->unsignedBigInteger('prestation_id')->nullable();
                $table->enum('status', ['en attente', 'approuvée', 'refusée'])->default('en attente');
                $table->dateTime('date_approuve')->nullable();
                $table->dateTime('date_refus')->nullable();
                $table->double("montant_reduction")->nullable();
                $table->string("motif_refus")->nullable();
                $table->string("motif_acceptation")->nullable();

                $table->unsignedBigInteger('refused_by')->nullable();
                $table->unsignedBigInteger('approuved_by')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->unsignedBigInteger('updated_by')->nullable();

                $table->foreign('reduction_id')->references('id')->on('reductions')->cascadeOnDelete();
                $table->foreign('prestation_id')->references('id')->on('prestations')->nullOnDelete();
                $table->foreign('refused_by')->references('id')->on('users')->nullOnDelete();
                $table->foreign('approuved_by')->references('id')->on('users')->nullOnDelete();
                $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
                $table->foreign('updated_by')->references('id')->on('users')->nullOnDelete();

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
        Schema::dropIfExists('reduction_prestation');
    }
};
