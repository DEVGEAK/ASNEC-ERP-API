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
        Schema::create('pathologie_department', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger("department_id")->nullable();
            $table->unsignedBigInteger("pathologie_id")->nullable();
            $table->boolean("is_active")->default(true);

            $table->foreign("department_id")->references("id")->on("departments")->cascadeOnDelete();
            $table->foreign("pathologie_id")->references("id")->on("pathologies")->cascadeOnDelete();

            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('plaintes');
    }
};
