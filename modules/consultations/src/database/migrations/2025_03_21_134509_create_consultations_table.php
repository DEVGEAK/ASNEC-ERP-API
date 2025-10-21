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
        Schema::create('consultations', function (Blueprint $table) {
            $table->id();
            $table->string("ref")->nullable()->unique()->index();
            $table->date('date_cons')->nullable();
            $table->longText('observations')->nullable();
            $table->enum("type", ["consultation", "suivi"])->default("consultation");
            $table->enum("statut_reference", ["non_traite", "traite", "NA"])->default("NA");

            $table->dateTime('date_fin')->nullable();
            $table->integer('duree_secondes')->nullable();
            $table->dateTime('date_debut')->nullable();
            //plainte_id
            $table->unsignedBigInteger('plainte_id')->nullable();
            $table->foreign('plainte_id')->references('id')->on('plaintes')->onDelete('cascade');
            $table->string('plainte_autre')->nullable();

            $table->unsignedBigInteger('department_id')->nullable();
            $table->unsignedBigInteger('conclusion_patient_id')->nullable();
            $table->unsignedBigInteger('agent_id');
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->unsignedBigInteger('patient_id');
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();

            $table->unsignedBigInteger("reception_id")->nullable();
            $table->longText('conclusion')->nullable();

            $table->foreign('conclusion_patient_id')->references('id')->on('conclusion_patients')->onDelete('cascade');
            $table->foreign('parent_id')->references('id')->on('consultations')->onDelete('cascade');
            $table->foreign('agent_id')->references('id')->on('agents')->onDelete('cascade');
            $table->foreign('patient_id')->references('id')->on('patients')->onDelete('cascade');
            $table->foreign("reception_id")->references("id")->on("receptions")->cascadeOnDelete();
            $table->foreign("department_id")->references("id")->on("departments")->cascadeOnDelete();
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
        Schema::dropIfExists('consultations');
    }
};
