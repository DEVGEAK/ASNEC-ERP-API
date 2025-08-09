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
        Schema::create('document_situations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger("comite_gestion_id")->nullable();
            $table->unsignedBigInteger("documents_strategique_id")->nullable();
            $table->unsignedBigInteger("document_id")->nullable();
            $table->unsignedBigInteger("element_document_id")->nullable();

            $table->enum('etat', ['approuvé', 'désapprouvé']);
            $table->text('commentaire')->nullable();

            $table->foreign("comite_gestion_id")
                ->references("id")->on("comite_gestions")->onDelete("cascade");

            $table->foreign("documents_strategique_id")
                ->references("id")->on("documents_strategiques")->onDelete("cascade");
            $table->foreign("element_document_id")
                ->references("id")->on("element_documents")->onDelete("cascade");
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('document_situations');
    }
};
