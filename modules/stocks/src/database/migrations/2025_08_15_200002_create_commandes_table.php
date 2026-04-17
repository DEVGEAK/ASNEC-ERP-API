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
        Schema::create('commandes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('expression_besoin_id')->nullable();
            $table->string('ref_commande', 50)->unique(); // Ex: CMD-2023-001
            $table->unsignedBigInteger('fournisseur_id')->nullable(); // références à la table tiers
            $table->date('date_commande');
            $table->enum('statut_livraison', ['EN_ATTENTE', 'CONFIRMEE', 'LIVREE_PARTIELLE', 'LIVREE', 'ANNULEE'])->default('EN_ATTENTE');
            $table->decimal('montant_total', 12, 2)->nullable(); // sera calculé automatiquement
            $table->text('description')->nullable();
            $table->string('motif_annulation')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->enum('priorite', ['URGENT', 'HAUTE', 'NORMALE', 'BASSE'])->default('NORMALE');
            $table->enum('statut', ['BROUILLON', 'VISEE', 'REJETEE','VALIDEE'])->default('BROUILLON');
            $table->enum('etat', ['EN_ATTENTE', 'TRAITE', 'ANNULEE'])->default('EN_ATTENTE');
            $table->enum('statut_archive', ['ARCHIVEE', 'NON_ARCHIVEE'])->default('NON_ARCHIVEE');
            $table->text('text_visa')->nullable();
            $table->text('text_validation')->nullable();
            $table->text('text_annulation')->nullable();
            $table->unsignedBigInteger('visa_by')->nullable();
            $table->timestamp('date_visa')->nullable();

            
            $table->enum('module', ['stock', 
            'depense'])->default('stock');

            //User
            $table->unsignedBigInteger('validation_by')->nullable();
            $table->unsignedBigInteger('rejet_by')->nullable();
            $table->unsignedBigInteger('annulation_by')->nullable();
            $table->unsignedBigInteger('traite_by')->nullable();
            $table->unsignedBigInteger('archive_by')->nullable();

            //Date
            $table->timestamp('date_validation')->nullable();
            $table->timestamp('date_rejet')->nullable();
            $table->timestamp('date_traite')->nullable();
            $table->timestamp('date_annulation')->nullable();
            $table->timestamp('date_archive')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->foreign('expression_besoin_id')->references('id')->on('expression_besoins');
            $table->foreign('fournisseur_id')->references('id')->on('tiers');
            $table->foreign('created_by')->references('id')->on('users');
            $table->foreign('updated_by')->references('id')->on('users');
            $table->foreign('visa_by')->references('id')->on('users');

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
        Schema::dropIfExists('commandes');
    }
};
