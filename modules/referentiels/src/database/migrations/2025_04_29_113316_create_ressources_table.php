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
        Schema::create('ressources', function (Blueprint $table) {
            $table->id();
            $table->string("code_ressource")->unique()->nullable();
            $table->string("name")->unique();
            $table->string("slug")->unique()->nullable();
            $table->string('description')->nullable();
            $table->boolean("status")->default(true);
            $table->unsignedBigInteger("categorie_ressource_id")->nullable();
            $table->unsignedBigInteger("created_by")->nullable();
            $table->unsignedBigInteger("updated_by")->nullable();

            $table->foreign('categorie_ressource_id')->references('id')
                ->on('categorie_ressources');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ressources');
    }
};
