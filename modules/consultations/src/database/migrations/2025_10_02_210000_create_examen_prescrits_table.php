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
        Schema::create('examen_prescrits', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('prestation_id');
            $table->unsignedBigInteger('prescription_examen_id');
            $table->enum('statut', [
                'DEMANDE',
                'EN_ATTENTE_ANALYSE',
                'ANALYSE_TERMINEE',
                'VALIDE_BIOLOGISTE',
                'ANNULE',
                'REPORTE'
            ])->default('DEMANDE')->comment('État d\'avancement de cet examen');
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();

            $table->foreign('prestation_id')->references('id')->on('prestations')->onDelete('cascade');
            $table->foreign('prescription_examen_id')->references('id')->on('prescription_examens')->onDelete('cascade');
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
        Schema::dropIfExists('examen_prescrits');
    }
};
