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
        Schema::create('ant_pb_mobilites', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger("informations_sanitaire_id")->nullable();

            $table->enum("type_mobilite", ["marche", "équilibre", "transfert"]); // Type de problème (ex : marche, équilibre, transfert)
            $table->enum("severite", ["léger", "modéré", "sévère"]); // Niveau de sévérité
            $table->enum("aide_technique", ["canne", "fauteuil roulant"])->nullable();
            $table->date("date_diagnostic")->nullable(); // Date du diagnostic ou de l’évaluation
            $table->text("impact_quotidien")->nullable(); // Description de l'impact sur la vie quotidienne
            $table->text("commentaire")->nullable(); // Commentaires supplémentaires (optionnel)

            $table->unsignedBigInteger("created_by")->nullable();
            $table->unsignedBigInteger("updated_by")->nullable();

            $table->foreign('created_by')->references('id')->on('users');
            $table->foreign('updated_by')->references('id')->on('users');
            $table->foreign('informations_sanitaire_id')->references('id')->on('informations_sanitaires');

            $table->timestamps();
            $table->softDeletes();
        });

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ant_pb_mobilites');
    }
};
