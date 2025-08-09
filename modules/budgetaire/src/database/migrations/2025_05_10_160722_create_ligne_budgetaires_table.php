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
        Schema::create('ligne_budgetaires', function (Blueprint $table) {
            $table->id();
            $table->string('code')->index();
            $table->string('titre')->unique();
            $table->boolean("visible_budgetaire")->default(true);
            $table->unsignedBigInteger("paragraphe_id");
            $table->foreign("paragraphe_id")
                ->references("id")->on("paragraphes")->onDelete("cascade");
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ligne_budgetaires');
    }
};
