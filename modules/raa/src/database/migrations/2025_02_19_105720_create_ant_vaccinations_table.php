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
        Schema::create('ant_vaccinations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger("informations_sanitaire_id")->nullable();
            $table->unsignedBigInteger("prestation_id")->nullable();
            $table->unsignedBigInteger("created_by")->nullable();
            $table->unsignedBigInteger("updated_by")->nullable();

            $table->string("nom_vaccin", 100); // Nom du vaccin administré
            $table->date("date_vaccination"); // Date de la vaccination
            $table->string("dose", 50); // Dose administrée (ex : 1ère dose, rappel)
            $table->string("lot_vaccin", 50)->nullable(); // Numéro de lot du vaccin
            $table->string("medecin_vaccinateur", 100)->nullable(); // Nom du médecin ou professionnel ayant administré le vaccin
            $table->string("lieu_vaccination", 100)->nullable(); // Lieu où le vaccin a été administré
            $table->text("reaction_vaccinale")->nullable(); // Réaction éventuelle après la vaccination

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
        Schema::dropIfExists('ant_vaccinations');
    }
};
