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
        Schema::create('ligne_besoins', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger("expression_besoin_id");
            $table->string("designation");
            $table->string("quantite");
            $table->string("prix_unitaire")->nullable();
            $table->foreign("expression_besoin_id")->references("id")->on("expression_besoins")->onDelete("cascade");
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ligne_besoins');
    }
};
