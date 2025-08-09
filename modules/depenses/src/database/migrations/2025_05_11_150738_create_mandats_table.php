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
        Schema::create('mandats', function (Blueprint $table) {
            $table->id();
            $table->string("ref")->unique();
            $table->date("date_mandat");
            $table->decimal('montant', 20, 2)->nullable();
            $table->unsignedBigInteger("document_engagement_id");
            $table->unsignedBigInteger("parent_id")->nullable();
            $table->unsignedBigInteger("ligne_budgetaire_id");
            $table->enum("status", ["brouillon", "valide"])->default("brouillon");
            $table->enum("status_archivage", ["en_attente", "archive"])->default("en_attente");
            $table->enum("etat_traitement", ["en_attente",
                "attente_validation_dcb",
                "attente_validation_dg",
                "signe", "agent_comptable", "solde", "fonds_valeur", "depense", "etablissement_bon_caisse", "termine"])->default("en_attente");
            $table->enum("etat_paiement", ["en_attente","instance_paiement", "paye", "rejete"])->default("en_attente");
            $table->enum("etat_programmation", ["en_attente","programme", "termine"])->default("en_attente");
            $table->text("observations")->nullable();
            $table->unsignedBigInteger("created_by")->nullable();
            $table->unsignedBigInteger("updated_by")->nullable();
            $table->foreign("document_engagement_id")->references("id")->on("document_engagements")->onDelete("cascade");
            $table->foreign("parent_id")->references("id")->on("mandats")->onDelete("cascade");
            $table->foreign("ligne_budgetaire_id")->references("id")->on("ligne_budgetaires")->onDelete("cascade");
            $table->foreign("created_by")->references("id")->on("users")->onDelete("cascade");
            $table->foreign("updated_by")->references("id")->on("users")->onDelete("cascade");
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('mandats');
    }
};
