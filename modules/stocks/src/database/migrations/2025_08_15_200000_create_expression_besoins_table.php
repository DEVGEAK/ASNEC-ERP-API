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
        if (\Illuminate\Support\Facades\DB::connection()->getDatabaseName() === config('database.connections.master.database')) { return; }
        Schema::create('expression_besoins', function (Blueprint $table) {
            $table->id();
            $table->string('code_eb', 50)->unique(); // Ex: EB-2023-001
            $table->string('objet');
            $table->text('description')->nullable();
            $table->unsignedBigInteger('demandeur_id')->nullable();
            $table->unsignedBigInteger('departement_id'); // Département concerné
            $table->date('date_emission');
            //type
            $table->enum('module', ['stock', 
            'depense'])->default('stock');
            $table->date('date_besoin'); // Date à laquelle les articles sont nécessaires
            $table->enum('type_expression', ['COMMANDE_FOURNISSEUR', 
            'REAPPRO_ENTREPOT'])->default('COMMANDE_FOURNISSEUR');
            $table->text('motif_rejet')->nullable();
            $table->text('text_visa')->nullable();
            $table->text('text_validation')->nullable();
            $table->text('text_annulation')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();

            $table->enum('priorite', ['URGENT', 'HAUTE', 'NORMALE', 'BASSE'])->default('NORMALE');
            $table->enum('statut', ['BROUILLON', 'VISEE', 'REJETEE','VALIDEE'])->default('BROUILLON');
            $table->enum('etat', ['EN_ATTENTE', 'TRAITE', 'ANNULEE'])->default('EN_ATTENTE');
            $table->enum('statut_archive', ['ARCHIVEE', 'NON_ARCHIVEE'])->default('NON_ARCHIVEE');

            //User
            $table->unsignedBigInteger('validation_by')->nullable();
            $table->unsignedBigInteger('visa_by')->nullable();
            $table->unsignedBigInteger('rejet_by')->nullable();
            $table->unsignedBigInteger('annulation_by')->nullable();
            $table->unsignedBigInteger('traite_by')->nullable();
            $table->unsignedBigInteger('archive_by')->nullable();

            //Date
            $table->timestamp('date_validation')->nullable();
            $table->timestamp('date_visa')->nullable();
            $table->timestamp('date_rejet')->nullable();
            $table->timestamp('date_traite')->nullable();
            $table->timestamp('date_annulation')->nullable();
            $table->timestamp('date_archive')->nullable();


            $table->timestamps();
            $table->softDeletes();

            $table->foreign('demandeur_id')->references('id')->on('users');
            $table->foreign('departement_id')->references('id')->on('departments');
            $table->foreign('visa_by')->references('id')->on('users');
            $table->foreign('created_by')->references('id')->on('users');
            $table->foreign('updated_by')->references('id')->on('users');
            $table->foreign('validation_by')->references('id')->on('users');
            $table->foreign('rejet_by')->references('id')->on('users');
            $table->foreign('annulation_by')->references('id')->on('users');
            $table->foreign('traite_by')->references('id')->on('users');
            $table->foreign('archive_by')->references('id')->on('users');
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
