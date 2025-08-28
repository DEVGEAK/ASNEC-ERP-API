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
        Schema::create('commandes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('expression_besoin_id')->nullable();
            $table->string('ref_commande', 50)->unique(); // Ex: CMD-2023-001
            $table->unsignedBigInteger('fournisseur_id')->nullable(); // références à la table tiers
            $table->date('date_commande');
            $table->enum('statut', ['EN_ATTENTE', 'CONFIRMEE', 'LIVREE_PARTIELLE', 'LIVREE', 'ANNULEE'])->default('EN_ATTENTE');
            $table->decimal('montant_total', 12, 2)->nullable(); // sera calculé automatiquement
            $table->text('description')->nullable();
            //$table->enum('statut', ['EN_ATTENTE', 'CONFIRMEE', 'LIVREE_PARTIELLE', 'LIVREE', 'ANNULEE'])->default('EN_ATTENTE');
            $table->string('motif_annulation')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('expression_besoin_id')->references('id')->on('expression_besoins');
            $table->foreign('fournisseur_id')->references('id')->on('tiers');
            $table->foreign('created_by')->references('id')->on('users');
            $table->foreign('updated_by')->references('id')->on('users');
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
