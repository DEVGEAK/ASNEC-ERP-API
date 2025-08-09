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
        Schema::create('ant_ordonances', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger("ant_antecedent_id")->nullable();
            $table->unsignedBigInteger("prestation_id")->nullable();
            $table->string("posologie")->nullable();
            $table->integer("qte")->nullable();

            $table->foreign('ant_antecedent_id')->references('id')
                ->on('ant_antecedents');
            $table->foreign('prestation_id')->references('id')
                ->on('prestations');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ant_ordonances');
    }
};
