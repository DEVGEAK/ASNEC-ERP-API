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
        //La catégorie determine si médicaux, chirurgicaux
        //La catégorie determine si c'est allergie médicamenteuse, drépanocytose
        Schema::create('ant_types', function (Blueprint $table) {
            $table->id();
            $table->string("code_ant_type_allergie")->unique()->nullable();
            $table->uuid('uuid_ant_type_allergie')->unique()->nullable();
            $table->string("intero_ant_type_allergie")->unique()->nullable();
            $table->string("name");
            $table->string("slug")->nullable();
            $table->string("description")->nullable();
            $table->boolean("posted")->default(true);
            $table->enum("categorie", ["type_allergie", "type_antecedent", "categorie_antecedent"]);
            $table->unsignedBigInteger("parent_id")->nullable();// Pour lier la catégorie au type
            $table->unsignedBigInteger("created_by")->nullable();
            $table->unsignedBigInteger("updated_by")->nullable();

            $table->foreign('created_by')->references('id')
                ->on('users');
            $table->foreign('updated_by')->references('id')
                ->on('users');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ant_type_allergies');
    }
};
