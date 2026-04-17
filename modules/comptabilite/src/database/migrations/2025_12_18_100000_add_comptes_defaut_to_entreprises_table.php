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
        Schema::table('entreprises', function (Blueprint $table) {
            // Comptes clients/fournisseurs par défaut
            $table->unsignedBigInteger('compte_client_par_defaut_id')
                  ->nullable()
                  ->after('assujetti_tva')
                  ->comment('Compte client par défaut (ex: 411000)');
                  
            $table->unsignedBigInteger('compte_fournisseur_par_defaut_id')
                  ->nullable()
                  ->after('compte_client_par_defaut_id')
                  ->comment('Compte fournisseur par défaut (ex: 401000)');
            
            // Compte achat/charge par défaut
            $table->unsignedBigInteger('compte_achat_par_defaut_id')
                  ->nullable()
                  ->after('compte_fournisseur_par_defaut_id')
                  ->comment('Compte d\'achat par défaut (ex: 607000)');
                  
            // Compte vente/produit par défaut
            $table->unsignedBigInteger('compte_vente_par_defaut_id')
                  ->nullable()
                  ->after('compte_achat_par_defaut_id')
                  ->comment('Compte de vente par défaut (ex: 707000)');
            
            // Comptes TVA par défaut
            $table->unsignedBigInteger('compte_tva_collectee_par_defaut_id')
                  ->nullable()
                  ->after('compte_achat_par_defaut_id')
                  ->comment('Compte TVA collectée par défaut (ex: 44571)');
                  
            $table->unsignedBigInteger('compte_tva_deductible_par_defaut_id')
                  ->nullable()
                  ->after('compte_tva_collectee_par_defaut_id')
                  ->comment('Compte TVA déductible par défaut (ex: 44566)');
            
            // Index pour améliorer les performances
            $table->index('compte_client_par_defaut_id');
            $table->index('compte_fournisseur_par_defaut_id');
            $table->index('compte_achat_par_defaut_id');
            $table->index('compte_vente_par_defaut_id');
            $table->index('compte_tva_collectee_par_defaut_id');
            $table->index('compte_tva_deductible_par_defaut_id');
        });
        
        // Foreign keys pour les comptes comptables (ajoutées conditionnellement si la table plan_comptable existe)
        if (Schema::hasTable('plan_comptable')) {
            Schema::table('entreprises', function (Blueprint $table) {
                try {
                    $table->foreign('compte_client_par_defaut_id')
                          ->references('id')->on('plan_comptable')->nullOnDelete();
                } catch (\Exception $e) {
                    // Ignorer si la clé existe déjà
                }
                
                try {
                    $table->foreign('compte_fournisseur_par_defaut_id')
                          ->references('id')->on('plan_comptable')->nullOnDelete();
                } catch (\Exception $e) {
                    // Ignorer si la clé existe déjà
                }
                
                try {
                    $table->foreign('compte_achat_par_defaut_id')
                          ->references('id')->on('plan_comptable')->nullOnDelete();
                } catch (\Exception $e) {
                    // Ignorer si la clé existe déjà
                }
                
                try {
                    $table->foreign('compte_vente_par_defaut_id')
                          ->references('id')->on('plan_comptable')->nullOnDelete();
                } catch (\Exception $e) {
                    // Ignorer si la clé existe déjà
                }
                
                try {
                    $table->foreign('compte_tva_collectee_par_defaut_id')
                          ->references('id')->on('plan_comptable')->nullOnDelete();
                } catch (\Exception $e) {
                    // Ignorer si la clé existe déjà
                }
                
                try {
                    $table->foreign('compte_tva_deductible_par_defaut_id')
                          ->references('id')->on('plan_comptable')->nullOnDelete();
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
        Schema::table('entreprises', function (Blueprint $table) {
            // Supprimer les foreign keys d'abord
            $table->dropForeign(['compte_client_par_defaut_id']);
            $table->dropForeign(['compte_fournisseur_par_defaut_id']);
            $table->dropForeign(['compte_achat_par_defaut_id']);
            $table->dropForeign(['compte_vente_par_defaut_id']);
            $table->dropForeign(['compte_tva_collectee_par_defaut_id']);
            $table->dropForeign(['compte_tva_deductible_par_defaut_id']);
            
            // Supprimer les colonnes
            $table->dropColumn([
                'compte_client_par_defaut_id',
                'compte_fournisseur_par_defaut_id',
                'compte_achat_par_defaut_id',
                'compte_vente_par_defaut_id',
                'compte_tva_collectee_par_defaut_id',
                'compte_tva_deductible_par_defaut_id',
            ]);
        });
    }
};
