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
        // classification thématique ou logique (Radiologie, Laboratoire, Consultation, etc.)
        Schema::create('categorie_prestations', function (Blueprint $table) {
            $table->id();
            $table->string("code_categorie_prestation_sys")->unique()->nullable();
            $table->string("code_categorie_prestation")->unique()->nullable();
            $table->string("name");
            $table->string("slug")->nullable();
            $table->enum('type', ['ARTICLE', 'SERVICE'])->default('SERVICE')->comment('Type de catégorie (ARTICLE ou SERVICE)');
            
            // Comptes comptables (références vers plan_comptable)
            $table->unsignedBigInteger('compte_base_id')->nullable()->comment('Compte comptable de base pour le montant HT - FK vers plan_comptable');
            $table->unsignedBigInteger('compte_plan_comptable_vente_id')->nullable()->comment('Compte comptable pour les ventes - FK vers plan_comptable');
            $table->unsignedBigInteger('compte_plan_comptable_achat_id')->nullable()->comment('Compte comptable pour les achats - FK vers plan_comptable');
            $table->unsignedBigInteger('compte_stock_plan_comptable_id')->nullable()->comment('Compte comptable pour le stock - FK vers plan_comptable');
            $table->unsignedBigInteger('compte_variation_stock_plan_comptable_id')->nullable()->comment('Compte comptable pour la variation de stock - FK vers plan_comptable');
            
            $table->unsignedBigInteger("created_by")->nullable();
            $table->unsignedBigInteger("updated_by")->nullable();
            $table->unsignedBigInteger("deleted_by")->nullable();
            $table->timestamps();
            $table->softDeletes();
            
            // Index pour améliorer les performances
            $table->index('compte_base_id', 'compte_base');
            $table->index('compte_plan_comptable_vente_id', 'compte_vente');
            $table->index('compte_plan_comptable_achat_id', 'compte_achat');
            $table->index('compte_stock_plan_comptable_id', 'compte_stock');
            $table->index('compte_variation_stock_plan_comptable_id', 'compte_variation');
            $table->index('type');
        });
        
        // Foreign keys pour les comptes comptables (ajoutées conditionnellement si la table plan_comptable existe)
        if (Schema::hasTable('plan_comptable')) {
            Schema::table('categorie_prestations', function (Blueprint $table) {
                try {
                    $table->foreign('compte_base_id')->references('id')->on('plan_comptable')->onDelete('set null');
                } catch (\Exception $e) {
                    // Ignorer si la clé existe déjà
                }
                
                try {
                    $table->foreign('compte_plan_comptable_vente_id')->references('id')->on('plan_comptable')->onDelete('set null');
                } catch (\Exception $e) {
                    // Ignorer si la clé existe déjà
                }
                
                try {
                    $table->foreign('compte_plan_comptable_achat_id')->references('id')->on('plan_comptable')->onDelete('set null');
                } catch (\Exception $e) {
                    // Ignorer si la clé existe déjà
                }
                
                try {
                    $table->foreign('compte_stock_plan_comptable_id')->references('id')->on('plan_comptable')->onDelete('set null');
                } catch (\Exception $e) {
                    // Ignorer si la clé existe déjà
                }
                
                try {
                    $table->foreign('compte_variation_stock_plan_comptable_id')->references('id')->on('plan_comptable')->onDelete('set null');
                } catch (\Exception $e) {
                    // Ignorer si la clé existe déjà
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('categorie_prestations');
    }
};

