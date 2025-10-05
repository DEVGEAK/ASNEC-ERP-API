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
        Schema::create('alternatif_medicament_protocoles', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('protocole_id');
            $table->unsignedBigInteger('prestation_id');
            $table->timestamps();

            $table->foreign('protocole_id')->references('id')->on('protocoles')->onDelete('cascade');
            $table->foreign('prestation_id')->references('id')->on('prestations')->onDelete('cascade');

            $table->unique(['protocole_id', 'prestation_id'], 'alt_med_prot_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('alternatif_medicament_protocoles');
    }
};
