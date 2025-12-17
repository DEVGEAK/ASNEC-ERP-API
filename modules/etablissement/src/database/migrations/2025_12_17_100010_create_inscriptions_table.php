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
        Schema::create('inscriptions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('eleve_id');
            $table->unsignedBigInteger('department_id');
            $table->unsignedBigInteger('annee_scolaire_id');
            $table->unsignedBigInteger('classe_id');
            $table->date('date_inscription');
            $table->date('date_sortie')->nullable();
            $table->enum('statut_inscription', ['inscription', 'reinscription', 'transferé', 'abandon', 'radie'])->default('inscription');
            $table->integer('montant_a_payer')->default(0);
            $table->integer('montant_paye')->default(0);
            $table->integer('reste_a_payer')->default(0);
            $table->enum('etat_paiement', ['en_attente', 'paye', 'partiellement_paye'])->default('en_attente');
            $table->timestamps();
            $table->softDeletes();

            // Clés étrangères
            $table->foreign('eleve_id')->references('id')->on('eleves')->onDelete('cascade');
            $table->foreign('department_id')->references('id')->on('departments')->onDelete('cascade');
            $table->foreign('annee_scolaire_id')->references('id')->on('annees_scolaires')->onDelete('cascade');
            $table->foreign('classe_id')->references('id')->on('classes')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('inscriptions');
    }
};

