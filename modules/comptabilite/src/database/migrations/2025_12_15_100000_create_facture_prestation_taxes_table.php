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
        if (!Schema::hasTable('facture_prestation_taxes')) {
            Schema::create('facture_prestation_taxes', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('facture_prestation_id');
                $table->unsignedBigInteger('taxe_id');
                $table->decimal('montant_taxe', 15, 2)->default(0)->comment('Montant calculé de la taxe');
                $table->decimal('taux', 5, 2)->comment('Taux de la taxe en pourcentage');
                $table->boolean('is_parent')->default(true)->comment('true si taxe parente, false si taxe enfant');
                $table->unsignedBigInteger('parent_taxe_id')->nullable()->comment('ID de la taxe parente si c\'est une taxe enfant');
                
                $table->unsignedBigInteger('created_by')->nullable();
                $table->unsignedBigInteger('updated_by')->nullable();
                
                // Foreign keys
                $table->foreign('facture_prestation_id')->references('id')->on('facture_prestations')->cascadeOnDelete();
                $table->foreign('taxe_id')->references('id')->on('taxes')->cascadeOnDelete();
                $table->foreign('parent_taxe_id')->references('id')->on('facture_prestation_taxes')->nullOnDelete();
                $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
                $table->foreign('updated_by')->references('id')->on('users')->nullOnDelete();
                
                // Index
                $table->index('facture_prestation_id');
                $table->index('taxe_id');
                $table->index('is_parent');
                $table->index('parent_taxe_id');
                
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
        Schema::dropIfExists('facture_prestation_taxes');
    }
};

