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
        Schema::create('document_historiques', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger("document_engagement_id");
            $table->unsignedBigInteger("user_id");
            $table->string('motif')->nullable();
            $table->unsignedBigInteger("department_sender_id")->nullable();

            $table->foreign("document_engagement_id")->references("id")->on("document_engagements")->onDelete("cascade");
            $table->foreign("user_id")->references("id")->on("users")->onDelete("cascade");
            $table->foreign("department_sender_id")->references("id")->on("departments")->onDelete("cascade");
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('document_historiques');
    }
};
