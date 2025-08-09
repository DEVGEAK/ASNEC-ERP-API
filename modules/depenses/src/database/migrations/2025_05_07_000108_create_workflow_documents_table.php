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
        Schema::create('workflow_documents', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger("document_engagement_id");
            $table->unsignedBigInteger("user_send_id");
            $table->unsignedBigInteger("user_receive_id")->nullable();
            $table->unsignedBigInteger("department_receive_id")->nullable();
            $table->unsignedBigInteger("department_send_id");
            $table->enum("status", ["envoye", "reçu", "renvoyer"])->default("envoye");
            $table->enum("status_traitement", ["en cours", "traité", "rejeté"])->default("en cours");
            $table->date("date_send");
            $table->date("date_receive")->nullable();
            $table->date("date_traitement")->nullable();
            $table->string("motif")->nullable();
            $table->foreign("document_engagement_id")->references("id")->on("document_engagements")->onDelete("cascade");
            $table->foreign("user_send_id")->references("id")->on("users")->onDelete("cascade");
            $table->foreign("user_receive_id")->references("id")->on("users")->onDelete("cascade");
            $table->foreign("department_receive_id")->references("id")->on("departments")->onDelete("cascade");
            $table->foreign("department_send_id")->references("id")->on("departments")->onDelete("cascade");
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('workflow_documents');
    }
};
