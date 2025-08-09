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
        Schema::create('ant_obstetricaux', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger("informations_sanitaire_id")->nullable();
            $table->integer("nombre_enfant")->nullable();
            $table->integer("enfant_vivant")->nullable();
            $table->integer("enfant_decede")->nullable();
            $table->double("poids_naissance")->nullable();
            $table->integer("nombre_fausse_couche")->nullable();
            $table->text("circonstances")->nullable();
            $table->boolean("terme")->default(true);

            $table->foreign('informations_sanitaire_id')
                ->references('id')
                ->on('informations_sanitaires')
                ->onDelete('set null');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ant_obstetricaux');
    }
};
