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
        Schema::create('document_engagements', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger("parent_id")->nullable()->unique();
            $table->unsignedBigInteger("created_by")->nullable();
            $table->unsignedBigInteger("updated_by")->nullable();
            $table->unsignedBigInteger("fournisseur_id")->nullable();
            $table->unsignedBigInteger("element_document_id")->nullable();
            $table->unsignedBigInteger("ligne_budgetaire_id")->nullable();
            $table->string("observations")->nullable();
            $table->integer("step")->default(0);
            $table->enum("nature", ["bon-commande", "demande", "mandat", "bon_livraison", "bon-engagement"])->default("demande");
            $table->enum("type_procedure", ["normale", "simplifiée","avant_emission_titre"])->default("normale");
            $table->foreign("created_by")->references("id")->on("users")->onDelete("cascade");
            $table->foreign("updated_by")->references("id")->on("users")->onDelete("cascade");
            $table->foreign("parent_id")->references("id")->on("document_engagements")->onDelete("cascade");
            $table->foreign("fournisseur_id")->references("id")->on("departments")->onDelete("cascade");
            //$table->foreign("element_document_id")->references("id")->on("element_documents")->onDelete("cascade");
            //$table->foreign("ligne_budgetaire_d")->references("id")->on("ligne_budgetaires")->onDelete("cascade");
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('document_engagements');
    }
};
