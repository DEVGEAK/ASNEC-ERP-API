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
        Schema::create('liquidations', function (Blueprint $table) {
            $table->id();
            $table->string("ref")->unique();
            $table->date("date_liquidation");
            $table->unsignedBigInteger("bon_engagement_id")->nullable();
            $table->unsignedBigInteger("document_engagement_id")->nullable();
            $table->enum("status", ["brouillon", "valide"])->default("brouillon");
            $table->enum("status_liquidation", ["effectue", "en_attente", "rejete"])->default("en_attente");
            $table->text("observations")->nullable();
            $table->unsignedBigInteger("created_by")->nullable();
            $table->unsignedBigInteger("updated_by")->nullable();
            $table->foreign("bon_engagement_id")->references("id")->on("bon_engagements")->onDelete("cascade");
            $table->foreign("created_by")->references("id")->on("users")->onDelete("cascade");
            $table->foreign("updated_by")->references("id")->on("users")->onDelete("cascade");
            $table->foreign("document_engagement_id")->references("id")->on("document_engagements")->onDelete("cascade");
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('liquidations');
    }
};
