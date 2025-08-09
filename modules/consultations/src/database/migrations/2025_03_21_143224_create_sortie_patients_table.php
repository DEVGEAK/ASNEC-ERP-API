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
        Schema::create('sortie_patients', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger("admission_id")->nullable();
            $table->unsignedBigInteger("department_id")->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();

            $table->unsignedBigInteger("patient_id")->nullable();
            $table->dateTime('date_sortie')->nullable();

            $table->foreign('admission_id')->references('id')->on('admissions')->onDelete('cascade');
            $table->foreign('department_id')->references('id')->on('departments')->onDelete('cascade');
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
        Schema::dropIfExists('ordonance_consultation');
    }
};
