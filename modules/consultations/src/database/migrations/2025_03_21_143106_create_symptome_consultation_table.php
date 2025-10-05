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
        Schema::create('symptome_consultation', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger("symptome_id")->nullable();
            $table->unsignedBigInteger("consultation_id")->nullable();
            $table->integer('nombre_jours')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();

            $table->foreign('symptome_id')->references('id')->on('plaintes')->onDelete('cascade');
            $table->foreign('consultation_id')->references('id')->on('consultations')->onDelete('cascade');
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
        Schema::dropIfExists('plainte_consultation');
    }
};
