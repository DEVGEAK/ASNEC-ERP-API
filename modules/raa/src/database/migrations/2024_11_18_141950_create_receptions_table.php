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
        Schema::create('receptions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('patient_id')->nullable();
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->unsignedBigInteger('agent_id')->nullable();
            $table->dateTime('date_reception')->nullable();
            $table->unsignedBigInteger("created_by")->nullable();
            $table->unsignedBigInteger("updated_by")->nullable();
            $table->string("numero_personne_contact")->nullable();
            $table->string("nom_personne_contact")->nullable();
            $table->string("nep")->unique()->nullable();
            $table->boolean("is_archived")->default(false);
            $table->boolean("traite")->default(false);
            $table->dateTime("date_traite")->nullable();
            $table->unsignedBigInteger("traite_by")->nullable();
            $table->text("raison_archivage")->nullable();
            $table->unsignedBigInteger("archived_by")->nullable();
            $table->timestamp("date_archivage")->nullable();
            $table->string("numero_ticket")->unique()->nullable();
            $table->enum("type_reception", ["Ordinaire", "Urgences"])->nullable();
            $table->enum("status", ["AC", "NC"])->default("AC");

            $table->enum("type_arrive", ["Référence", "Auto-référe", "Contre référés"])->nullable();
            $table->enum("relation", ["Conjoint(e)", "Ami(e)", "Frère", "Soeur", "Enfant", "Autre parent"])->nullable();

            // Ajout de la colonne urgence
            $table->boolean("urgence")->default(false);
            $table->string("urgence_motif")->nullable();
            $table->unsignedBigInteger("urgence_motif_id")->nullable();
            $table->enum("urgence_provenance", ["Domicile", "Hôpital","Autre", "Accident de la route"])->nullable();
            $table->enum("urgence_etat_patient", ["Conscient", "Inconscient", "Agité", "Mort"])->nullable();

            $table->unsignedBigInteger("department_id")->nullable();

            $table->unsignedBigInteger("reference_motif_id")->nullable();
            $table->string("reference_motif")->nullable();
            $table->unsignedBigInteger("reference_structure_id")->nullable();
            $table->unsignedBigInteger("structure_partenaire_id")->nullable();
            


            $table->foreign('patient_id')->references('id')->on('patients')->cascadeOnDelete();
            $table->foreign('parent_id')->references('id')->on('receptions')->cascadeOnDelete();
            $table->foreign('agent_id')->references('id')->on('agents')->cascadeOnDelete();
            $table->foreign('department_id')->references('id')->on('departments')->cascadeOnDelete();
            $table->foreign('structure_partenaire_id')->references('id')->on('departments')->cascadeOnDelete();
            //$table->foreign('motif_reference_id')->references('id')->on('motif_references')->cascadeOnDelete();
            //$table->foreign('motif_urgence_id')->references('id')->on('motif_urgences')->cascadeOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('admission_hospitalieres');
    }
};
