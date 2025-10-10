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
        Schema::create('soin_prescrits', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('prestation_id');
            $table->unsignedBigInteger('prescription_soin_id');
            $table->text('instruction_specifique')->nullable()->comment('Instruction spécifique pour ce soin');
            $table->integer('frequence_par_jour')->nullable()->comment('Nombre de fois par jour');
            $table->integer('duree_jours')->nullable()->comment('Durée en jours');
            $table->enum('statut', [
                'PRESCRIT',
                'EN_ATTENTE',
                'EN_COURS',
                'EFFECTUE',
                'ANNULE',
                'REPORTE'
            ])->default('PRESCRIT')->comment('État d\'avancement de ce soin');
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();

            $table->foreign('prestation_id')->references('id')->on('prestations')->onDelete('cascade');
            $table->foreign('prescription_soin_id')->references('id')->on('prescription_soins')->onDelete('cascade');
            $table->foreign("updated_by")->references("id")->on("users")->cascadeOnDelete();
            $table->foreign("created_by")->references("id")->on("users")->cascadeOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('soin_prescrits');
    }
};
