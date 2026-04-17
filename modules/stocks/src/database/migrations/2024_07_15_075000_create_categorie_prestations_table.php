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
            $table->unsignedBigInteger('compte_defaut_vente_id')->nullable()->comment('Compte comptable par défaut pour les ventes (code 701) - FK vers plan_comptable');
            $table->unsignedBigInteger('compte_defaut_achat_id')->nullable()->comment('Compte comptable par défaut pour les achats (code 601) - FK vers plan_comptable');
            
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
            $table->index('compte_defaut_vente_id', 'compte_defaut_vente');
            $table->index('compte_defaut_achat_id', 'compte_defaut_achat');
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
                
                try {
                    $table->foreign('compte_defaut_vente_id')->references('id')->on('plan_comptable')->onDelete('set null');
                } catch (\Exception $e) {
                    // Ignorer si la clé existe déjà
                }
                
                try {
                    $table->foreign('compte_defaut_achat_id')->references('id')->on('plan_comptable')->onDelete('set null');
                } catch (\Exception $e) {
                    // Ignorer si la clé existe déjà
                }
            });
        }
        
        // Si la table existe déjà, ajouter les colonnes si elles n'existent pas
        if (Schema::hasTable('categorie_prestations')) {
            Schema::table('categorie_prestations', function (Blueprint $table) {
                if (!Schema::hasColumn('categorie_prestations', 'compte_defaut_vente_id')) {
                    $table->unsignedBigInteger('compte_defaut_vente_id')->nullable()->after('compte_variation_stock_plan_comptable_id')
                        ->comment('Compte comptable par défaut pour les ventes (code 701) - FK vers plan_comptable');
                }
                
                if (!Schema::hasColumn('categorie_prestations', 'compte_defaut_achat_id')) {
                    $table->unsignedBigInteger('compte_defaut_achat_id')->nullable()->after('compte_defaut_vente_id')
                        ->comment('Compte comptable par défaut pour les achats (code 601) - FK vers plan_comptable');
                }
            });
            
            // Ajouter les index et clés étrangères si la table plan_comptable existe
            if (Schema::hasTable('plan_comptable')) {
                Schema::table('categorie_prestations', function (Blueprint $table) {
                    try {
                        if (Schema::hasColumn('categorie_prestations', 'compte_defaut_vente_id')) {
                            // Ajouter l'index
                            try {
                                $table->index('compte_defaut_vente_id', 'compte_defaut_vente');
                            } catch (\Exception $e) {
                                // Index existe déjà, ignorer
                            }
                            
                            // Ajouter la clé étrangère
                            try {
                                $table->foreign('compte_defaut_vente_id')->references('id')->on('plan_comptable')->onDelete('set null');
                            } catch (\Exception $e) {
                                // Clé étrangère existe déjà, ignorer
                            }
                        }
                        
                        if (Schema::hasColumn('categorie_prestations', 'compte_defaut_achat_id')) {
                            // Ajouter l'index
                            try {
                                $table->index('compte_defaut_achat_id', 'compte_defaut_achat');
                            } catch (\Exception $e) {
                                // Index existe déjà, ignorer
                            }
                            
                            // Ajouter la clé étrangère
                            try {
                                $table->foreign('compte_defaut_achat_id')->references('id')->on('plan_comptable')->onDelete('set null');
                            } catch (\Exception $e) {
                                // Clé étrangère existe déjà, ignorer
                            }
                        }
                    } catch (\Exception $e) {
                        // Ignorer les erreurs
                    }
                });
            }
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

