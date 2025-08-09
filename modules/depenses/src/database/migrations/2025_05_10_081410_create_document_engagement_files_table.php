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
        Schema::create('document_engagement_files', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger("document_engagement_id");
            $table->unsignedBigInteger("file_id");
            $table->boolean("is_principal")->default(false);
            $table->timestamps();

            $table->foreign("document_engagement_id")->references("id")->on("document_engagements")->onDelete("cascade");
            $table->foreign("file_id")->references("id")->on("files")->onDelete("cascade");
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('document_engagement_files');
    }
};
