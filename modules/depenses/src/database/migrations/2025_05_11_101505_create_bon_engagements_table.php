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
        Schema::create('bon_engagements', function (Blueprint $table) {
            $table->id();
            $table->string("ref")->unique();
            $table->date("date_emission");
            $table->decimal("montant_engagement", 15, 2);
            $table->enum("conclusion_engagement", ["valide", "en_attente"])->default("en_attente");
            $table->boolean("archive")->default(false);

            $table->enum("status", ["brouillon", "validé"])->default("brouillon");
            $table->enum("etat_traitement", ["en_attente", "en_cours", "approuvée","rejétée","attente_validation_dcb","attente_validation_dg","attente_validation_def", "termine"])->default("en_attente");
            $table->enum("status_archivage", ["en_attente", "archivé"])->default("en_attente");
            $table->enum("etat", ["paye", "mandate", "en_attente"])->default("en_attente");
            $table->unsignedBigInteger("document_engagement_id")->nullable();
            $table->unsignedBigInteger("department_id")->nullable();
            $table->unsignedBigInteger("created_by")->nullable();
            $table->unsignedBigInteger("updated_by")->nullable();
            $table->enum("type_procedure", ["normal", "simplifie", "exceptionnel"])->default("normal");
            $table->foreign("document_engagement_id")->references("id")->on("document_engagements")->onDelete("cascade");
            $table->foreign("created_by")->references("id")->on("users")->onDelete("cascade");
            $table->foreign("updated_by")->references("id")->on("users")->onDelete("cascade");
            $table->foreign("department_id")->references("id")->on("departments")->onDelete("cascade");
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bon_engagements');
    }
};
