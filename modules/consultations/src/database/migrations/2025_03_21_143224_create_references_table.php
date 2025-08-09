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
        Schema::create('references', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger("consultation_id")->nullable();
            $table->unsignedBigInteger("department_actuel_id")->nullable();
            $table->unsignedBigInteger("department_destination_id")->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->unsignedBigInteger('agent_id')->nullable();
            $table->unsignedBigInteger('patient_id')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->string('numero_reference')->nullable();
            $table->string('numero_admission')->nullable();
            $table->string('numero_transfert')->nullable();
            $table->date('date_reference_souhaite');
            $table->integer('nbre_jour_estimee');
            $table->text('motif_reference')->nullable();
            $table->enum("type", ["reference_externe", "billet_admission", "transfert_interne"])->default('billet_admission');


            $table->foreign('consultation_id')->references('id')->on('consultations')->onDelete('cascade');
            $table->foreign('department_actuel_id')->references('id')->on('departments')->onDelete('cascade');
            $table->foreign('department_destination_id')->references('id')->on('departments')->onDelete('cascade');
            $table->foreign("updated_by")->references("id")->on("users")->cascadeOnDelete();
            $table->foreign("created_by")->references("id")->on("users")->cascadeOnDelete();
            $table->foreign("agent_id")->references("id")->on("agents")->cascadeOnDelete();
            $table->foreign("patient_id")->references("id")->on("patients")->cascadeOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ordonance_consultation');
    }
};
