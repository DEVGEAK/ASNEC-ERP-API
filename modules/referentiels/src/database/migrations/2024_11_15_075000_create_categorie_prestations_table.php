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
        // classification thématique ou logique (Radiologie, Laboratoire, Consultation, etc.)
        Schema::create('categorie_prestations', function (Blueprint $table) {
            $table->id();
            $table->string("code_categorie_prestation_sys")->unique()->nullable();;
            $table->string("code_categorie_prestation")->unique()->nullable();
            $table->string("name");
            $table->string("slug")->nullable();
            $table->unsignedBigInteger("created_by")->nullable();
            $table->unsignedBigInteger("updated_by")->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('categorie_prestations');
    }
};
