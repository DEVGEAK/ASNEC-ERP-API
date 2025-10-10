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
        Schema::create('medicament_prescrits', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('prestation_id');
            $table->unsignedBigInteger('ordonnance_id');
            $table->string('posologie')->comment('Ex: 1 comprimé 3 fois par jour');
            $table->integer('quantite')->comment('Quantité prescrite');
            $table->integer('duree_jours')->nullable()->comment('Durée du traitement en jours');
            $table->enum('voie_administration', ['ORALE', 'IV', 'IM', 'SC', 'TOPICALE', 'RECTALE', 'AUTRE'])->default('ORALE');
            $table->text('instruction_particuliere')->nullable()->comment('Instructions particulières pour ce médicament');
            $table->boolean('substitution_autorisee')->default(true)->comment('Substitution par générique autorisée');
            $table->integer('quantite_delivree')->default(0)->comment('Quantité déjà délivrée');
            $table->enum('statut', [
                'PRESCRIT',
                'EN_ATTENTE_DELIVRANCE',
                'DELIVRE_PARTIEL',
                'DELIVRE_TOTAL',
                'ANNULE'
            ])->default('PRESCRIT');
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();

            $table->foreign('prestation_id')->references('id')->on('prestations')->onDelete('cascade');
            $table->foreign('ordonnance_id')->references('id')->on('ordonnances')->onDelete('cascade');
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
        Schema::dropIfExists('medicament_prescrits');
    }
};
