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
        Schema::create('departments', function (Blueprint $table) {
            $table->id();
            $table->string("code_department_sys")->unique();
            $table->string("code_department")->unique()->nullable();
            $table->unsignedBigInteger("category_department_id")->nullable();
            $table->unsignedBigInteger("type_department_id");
            $table->string("name")->unique();
            $table->string("description")->nullable();
            $table->string("slug")->nullable();
            $table->string("adresse")->nullable();
            $table->string("telephone")->nullable();
            $table->string("email")->nullable();
            $table->boolean("status")->default(false);
            $table->boolean("visible_acceuil")->default(false);
            $table->boolean("service_urgence")->default(false);
            $table->unsignedBigInteger("parent_id")->nullable();
            $table->unsignedBigInteger("created_by")->nullable();
            $table->unsignedBigInteger("updated_by")->nullable();
            $table->unsignedBigInteger("delete_by")->nullable();

            $table->foreign("parent_id")
                ->references("id")->on("departments")->onDelete("cascade");
            $table->foreign("type_department_id")
                ->references("id")->on("type_departments")->onDelete("cascade");
            $table->foreign("category_department_id")
                ->references("id")->on("category_departments")->onDelete("cascade");
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('departments');
    }
};
