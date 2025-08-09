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
        Schema::create('rendez_vous', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained('patients')->onDelete('cascade');
            $table->string("ref")->nullable()->unique();
            $table->unsignedBigInteger("parent_id")->nullable();
            $table->unsignedBigInteger("agent_id")->nullable();
            $table->unsignedBigInteger("department_id")->nullable();
            $table->enum('motif', ['Consultation', 'Suivi', 'Examen', 'Contrôle', 'Autre'])->default('consultation');
            $table->string("motif_autre")->nullable();
            $table->text('contenu')->nullable();
            $table->text('contenu_traite')->nullable();
            $table->date('date_programme')->nullable();
            $table->date('date_rappel')->nullable();
            $table->time('heure_debut')->nullable();
            $table->time('heure_fin')->nullable();
            $table->unsignedBigInteger("created_by")->nullable();
            $table->unsignedBigInteger("updated_by")->nullable();
            $table->unsignedBigInteger("delete_by")->nullable();
            $table->unsignedBigInteger("traited_by")->nullable();
            $table->unsignedBigInteger("consultation_id")->nullable();
            $table->enum('etat', ['normal', 'urgent'])->default('normal');
            $table->enum('statut', ['Prévu', 'Effectué', 'Annulé', 'Reporté'])->default('Prévu');

            //$table->foreign('consultation_id')->references('id')->on('consultations')->onDelete('cascade');
            $table->foreign('parent_id')->references('id')->on('rendez_vous')->onDelete('cascade');
            $table->foreign('department_id')->references('id')->on('departments')->onDelete('cascade');
            $table->foreign('agent_id')->references('id')->on('agents')->onDelete('cascade');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rendez_vouses');
    }
};
