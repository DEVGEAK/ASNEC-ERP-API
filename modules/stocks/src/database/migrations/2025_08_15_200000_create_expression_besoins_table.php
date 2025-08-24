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
            $table->string('code_eb', 50)->unique(); // Ex: EB-2023-001
            $table->string('objet');
            $table->text('description')->nullable();
            $table->unsignedBigInteger('demandeur_id')->nullable();
            $table->unsignedBigInteger('departement_id'); // Département concerné
            $table->date('date_emission');
            $table->date('date_besoin'); // Date à laquelle les articles sont nécessaires
            $table->enum('priorite', ['URGENT', 'HAUTE', 'NORMALE', 'BASSE'])->default('NORMALE');
            $table->enum('statut', ['BROUILLON', 'TRAITE', 'VALIDEE', 'APPROUVEE', 'REJETEE', 'SATISFAITE', 'PARTIELLEMENT_SATISFAITE'])->default('BROUILLON');
            $table->enum('type_expression', ['COMMANDE_FOURNISSEUR', 'REAPPRO_ENTREPOT'])->default('COMMANDE_FOURNISSEUR');
            $table->text('motif_rejet')->nullable();
            $table->timestamp('date_validation')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('demandeur_id')->references('id')->on('users');
            $table->foreign('departement_id')->references('id')->on('departments');
            $table->foreign('created_by')->references('id')->on('users');
            $table->foreign('updated_by')->references('id')->on('users');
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
