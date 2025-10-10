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
        Schema::create('prescriptions_protocole', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('protocole_id');
            $table->unsignedBigInteger('prestation_id');
            $table->string('posologie', 200)->nullable();
            $table->integer('duree_jours')->nullable();
            $table->enum('voie_administration', ['ORALE', 'IV', 'IM', 'SC', 'TOPICALE'])->default('ORALE');
            $table->string('condition_prescription', 500)->nullable();
            $table->timestamps();

            $table->foreign('protocole_id')->references('id')->on('protocoles')->onDelete('cascade');
            $table->foreign('prestation_id')->references('id')->on('prestations')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('prescriptions_protocole');
    }
};
