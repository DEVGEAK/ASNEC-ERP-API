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
        Schema::create('element_document_ressource', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger("element_document_id")->nullable();
            $table->unsignedBigInteger("ressource_id")->nullable();
            $table->integer("qte")->nullable();

            $table->foreign("element_document_id")
                ->references("id")->on("element_documents")->onDelete("cascade");
            //$table->foreign("ressource_id")->references("id")->on("ressources")->onDelete("cascade");
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('element_document_ressource');
    }
};
