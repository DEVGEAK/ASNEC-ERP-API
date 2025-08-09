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
        Schema::create('prestations', function (Blueprint $table) {
            $table->id();
            $table->string("name");
            $table->string("description")->nullable();
            $table->string("short_name")->nullable();
            $table->string("slug")->nullable();
            $table->enum("type", ["MEDICAMENT", "SOIN", "EXAMEN", "PRESTATION"])->nullable();
            $table->string("duree_estimee")->nullable();
            $table->unsignedBigInteger("categorie_prestation_id")->nullable();
            $table->boolean("is_active")->default(true);
            $table->boolean("is_free")->default(false);
            $table->boolean("acompte_autorise")->default(true);
            $table->unsignedBigInteger("created_by")->nullable();
            $table->unsignedBigInteger("updated_by")->nullable();

            $table->foreign("categorie_prestation_id")->references("id")
                ->on("categorie_prestations")->cascadeOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('prestations');
    }
};
