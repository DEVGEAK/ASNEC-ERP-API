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
        Schema::table('categorie_prestations', function (Blueprint $table) {
            // Ajouter le champ type
            if (!Schema::hasColumn('categorie_prestations', 'type')) {
                $table->enum('type', ['ARTICLE', 'SERVICE'])->default('SERVICE')->after('slug')->comment('Type de catégorie (ARTICLE ou SERVICE)');
            }
            
            // Supprimer les champs TVA
            if (Schema::hasColumn('categorie_prestations', 'taux_tva_vente_id')) {
                $table->dropForeign(['taux_tva_vente_id']);
                $table->dropIndex(['taux_tva_vente_id']);
                $table->dropColumn('taux_tva_vente_id');
            }
            
            if (Schema::hasColumn('categorie_prestations', 'taux_tva_achat_id')) {
                $table->dropForeign(['taux_tva_achat_id']);
                $table->dropIndex(['taux_tva_achat_id']);
                $table->dropColumn('taux_tva_achat_id');
            }
            
            // Supprimer les champs comptes plan comptable vente/achat
            if (Schema::hasColumn('categorie_prestations', 'compte_plan_comptable_vente_id')) {
                $table->dropForeign(['compte_plan_comptable_vente_id']);
                $table->dropIndex(['compte_plan_comptable_vente_id']);
                $table->dropColumn('compte_plan_comptable_vente_id');
            }
            
            if (Schema::hasColumn('categorie_prestations', 'compte_plan_comptable_achat_id')) {
                $table->dropForeign(['compte_plan_comptable_achat_id']);
                $table->dropIndex(['compte_plan_comptable_achat_id']);
                $table->dropColumn('compte_plan_comptable_achat_id');
            }
            
            // Ajouter les nouveaux champs comptes stock
            if (!Schema::hasColumn('categorie_prestations', 'compte_stock_plan_comptable_id')) {
                $table->unsignedBigInteger('compte_stock_plan_comptable_id')
                    ->nullable()
                    ->after('type')
                    ->comment('Compte comptable pour le stock');
                
                $table->foreign('compte_stock_plan_comptable_id', 'cat_prest_compte_stock_fk')
                    ->references('id')
                    ->on('plan_comptable')
                    ->onDelete('set null');
                
                $table->index('compte_stock_plan_comptable_id', 'idx_cat_prest_stock');
            }
            
            if (!Schema::hasColumn('categorie_prestations', 'compte_variation_stock_plan_comptable_id')) {
                $table->unsignedBigInteger('compte_variation_stock_plan_comptable_id')
                    ->nullable()
                    ->after('compte_stock_plan_comptable_id')
                    ->comment('Compte comptable pour la variation de stock');
                
                $table->foreign('compte_variation_stock_plan_comptable_id', 'cat_prest_compte_var_stock_fk')
                    ->references('id')
                    ->on('plan_comptable')
                    ->onDelete('set null');
                
                $table->index('compte_variation_stock_plan_comptable_id', 'idx_cat_prest_var_stock');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('categorie_prestations', function (Blueprint $table) {
            // Supprimer les nouveaux champs
            if (Schema::hasColumn('categorie_prestations', 'compte_variation_stock_plan_comptable_id')) {
                $table->dropForeign('cat_prest_compte_var_stock_fk');
                $table->dropIndex('idx_cat_prest_var_stock');
                $table->dropColumn('compte_variation_stock_plan_comptable_id');
            }
            
            if (Schema::hasColumn('categorie_prestations', 'compte_stock_plan_comptable_id')) {
                $table->dropForeign('cat_prest_compte_stock_fk');
                $table->dropIndex('idx_cat_prest_stock');
                $table->dropColumn('compte_stock_plan_comptable_id');
            }
            
            if (Schema::hasColumn('categorie_prestations', 'type')) {
                $table->dropColumn('type');
            }
            
            // Restaurer les anciens champs (optionnel, selon vos besoins)
            // Note: Cette partie est commentée car elle nécessiterait de connaître les valeurs précédentes
        });
    }
};

