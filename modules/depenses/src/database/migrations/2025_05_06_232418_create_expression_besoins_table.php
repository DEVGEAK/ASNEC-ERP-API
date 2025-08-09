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
        Schema::create('expression_besoins', function (Blueprint $table) {
            $table->id();
            $table->string("ref")->unique();
            $table->string("ref_commande")->nullable()->unique();
            $table->string("objet")->nullable();
            //engagement
            $table->boolean("step_expression_besoin_valide_dg")->default(false);
            $table->boolean("step_bon_commande_initie_logistique")->default(false);
            $table->boolean("step_bon_commande_visa_def")->default(false);
            $table->boolean("step_bon_engagement_initie_def")->default(false);
            $table->boolean("step_bon_engagement_commande_visa_dcb")->default(false);
            $table->boolean("step_valide_dg_bc")->default(false);
            //fin engagement
            $table->boolean("info_expression_besoin")->default(false);
            $table->boolean("info_bon_commande")->default(false);
            $table->boolean("info_livraison")->default(false);
            $table->boolean("info_mandat")->default(false);
            $table->boolean("info_paiement")->default(false);
            //info
            $table->text("justification")->nullable();
            $table->enum("status", ["brouillon", "validé"])->default("brouillon");
            $table->enum("etat_traitement", ["en_attente", "en_cours", "approuvée","rejétée",
            "attente_validation_dcb","attente_validation_dg","attente_validation_def", "livre", "termine"])->default("en_attente");
            $table->enum("status_archivage", ["en_attente", "archivé"])->default("en_attente");
            $table->unsignedBigInteger("department_demandeur_id");
            $table->unsignedBigInteger("type_besoin_id");
            $table->unsignedBigInteger("user_id");
            $table->foreign("type_besoin_id")->references("id")->on("type_besoins")->onDelete("cascade");
            $table->unsignedBigInteger("document_engagement_id")->nullable();
            $table->foreign("department_demandeur_id")->references("id")->on("departments")->onDelete("cascade");
            $table->foreign("user_id")->references("id")->on("users")->onDelete("cascade");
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
        Schema::dropIfExists('expression_besoins');
    }
};
