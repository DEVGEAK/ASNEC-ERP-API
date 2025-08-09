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
        Schema::create('initialisation_budgets', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique()->nullable();
            $table->string('titre');
            $table->string('referentiel')->nullable();
            $table->text('description')->nullable();
            $table->date('date_ouverture')->nullable();
            $table->date('date_cloture')->nullable();
            $table->enum('etat', ['brouillon', 'valide', 'cloture'])->default('valide');
            $table->double("montant_total_estime")->nullable();
            $table->unsignedBigInteger("documents_strategique_id");

            $table->unsignedBigInteger("created_by")->nullable();
            $table->unsignedBigInteger("updated_by")->nullable();

            $table->foreign("created_by")
                ->references("id")->on("users")->onDelete("cascade");
            $table->foreign("updated_by")
                ->references("id")->on("users")->onDelete("cascade");

            $table->foreign("documents_strategique_id")
                ->references("id")->on("documents_strategiques")->onDelete("cascade");
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('initialisation_budgets');
    }
};
