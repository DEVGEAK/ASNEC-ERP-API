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
        Schema::create('ant_habitudes_vies', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger("informations_sanitaire_id")->nullable();
            $table->unsignedBigInteger("prestation_id")->nullable();
            $table->date('date_debut')->nullable();
            $table->date('date_fin')->nullable();

            $table->enum("type_habitude", ["tabagisme","activité physique", "alimentation"])->nullable();
            $table->text("description");
            $table->enum("frequence", ["quotidien", "occasionnel"]);
            $table->date("date_evaluation"); // Date de l'évaluation ou de la déclaration
            $table->enum("impact_sante", ["postitif", "négatif", "neutre"]);

            $table->unsignedBigInteger("created_by")->nullable();
            $table->unsignedBigInteger("updated_by")->nullable();

            $table->foreign('created_by')->references('id')->on('users');
            $table->foreign('updated_by')->references('id')->on('users');
            $table->foreign('informations_sanitaire_id')->references('id')->on('informations_sanitaires');
            $table->foreign('prestation_id')->references('id')->on('prestations');

            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ant_habitudes_vies');
    }
};
