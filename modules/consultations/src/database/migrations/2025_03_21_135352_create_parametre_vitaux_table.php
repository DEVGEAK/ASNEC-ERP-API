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
        Schema::create('parametre_vitaux', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger("consultation_id")->nullable();
            $table->decimal('temperature', 5, 2)->nullable();
            $table->decimal('poids', 5, 2)->nullable();
            $table->decimal('taille', 5, 2)->nullable();
            $table->decimal('tension_arterielle', 5, 2)->nullable();
            $table->decimal('respiration', 5, 2)->nullable();
            $table->decimal('frequence_cardiaque', 5, 2)->nullable();
            $table->string("perimetre_cranien")->nullable();
            $table->string("perimetre_thoracique")->nullable();
            $table->string("perimetre_brachial")->nullable();
            $table->string("perimetre_abdominal")->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();

            $table->foreign('consultation_id')->references('id')->on('consultations')->onDelete('cascade');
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
        Schema::dropIfExists('prescription_soins');
    }
};
