<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('ant_antecedents', function (Blueprint $table) {
            // Informations de base
            $table->id();
            $table->text('description')->nullable();
            $table->date('date_debut')->nullable();
            $table->date('date_operation')->nullable();
            $table->date('date_fin')->nullable();
            $table->enum('statut', ['actif', 'resolu', 'en_cours', 'inconnu'])->default('actif');
            $table->enum('severite', ['faible', 'moderee', 'severe', 'inconnue'])->default('inconnue');

            $table->integer("rang_famille")->nullable();
            $table->integer("nombre_ligne")->nullable();
            $table->enum("type_tare", ["AS", "SS"])->nullable();

            // Suivi médical
            $table->string('medecin_referent')->nullable();
            $table->string('contact_medecin_referent')->nullable();
            $table->date('derniere_consultation')->nullable();
            $table->string('lieu_suivi')->nullable();

            // Relations
            $table->unsignedBigInteger('informations_sanitaire_id')->nullable();
            $table->unsignedBigInteger('ant_type_id')->nullable();
            $table->unsignedBigInteger('prestation_id')->nullable();

            // Maladie chronique
            $table->string('nom_maladie')->nullable();
            $table->text('traitement_en_cours')->nullable();
            $table->date('date_diagnostic')->nullable();

            // Allergie
            $table->text('reaction')->nullable();
            $table->date('date_decouverte')->nullable();
            $table->enum('statut_allergie', ['confirmee', 'suspectee'])->nullable();

            // Métadonnées
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            // Clés étrangères
            $table->foreign('created_by')
                ->references('id')
                ->on('users')
                ->onDelete('set null');

            $table->foreign('ant_type_id')
                ->references('id')
                ->on('ant_types')
                ->onDelete('set null');

            $table->foreign('updated_by')
                ->references('id')
                ->on('users')
                ->onDelete('set null');

            $table->foreign('informations_sanitaire_id')
                ->references('id')
                ->on('informations_sanitaires')
                ->onDelete('set null');

            $table->foreign('prestation_id')
                ->references('id')
                ->on('prestations')
                ->onDelete('set null');
        });
    }

    public function down()
    {
        Schema::dropIfExists('ant_antecedents');
    }
};
