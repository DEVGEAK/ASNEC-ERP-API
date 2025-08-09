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
        Schema::create('assurance_prestations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('assurance_id')->nullable();
            $table->unsignedBigInteger('prestation_id')->nullable();
            $table->double('taux')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('assurance_prestations');
    }
};
