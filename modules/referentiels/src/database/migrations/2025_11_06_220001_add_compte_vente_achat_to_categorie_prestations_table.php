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
            // Ajouter le champ compte vente
            if (!Schema::hasColumn('categorie_prestations', 'compte_plan_comptable_vente_id')) {
                $table->unsignedBigInteger('compte_plan_comptable_vente_id')
                    ->nullable()
                    ->after('compte_variation_stock_plan_comptable_id')
                    ->comment('Compte comptable pour la vente');
                
                $table->foreign('compte_plan_comptable_vente_id', 'cat_prest_compte_vente_fk')
                    ->references('id')
                    ->on('plan_comptable')
                    ->onDelete('set null');
                
                $table->index('compte_plan_comptable_vente_id');
            }
            
            // Ajouter le champ compte achat
            if (!Schema::hasColumn('categorie_prestations', 'compte_plan_comptable_achat_id')) {
                $table->unsignedBigInteger('compte_plan_comptable_achat_id')
                    ->nullable()
                    ->after('compte_plan_comptable_vente_id')
                    ->comment('Compte comptable pour l\'achat');
                
                $table->foreign('compte_plan_comptable_achat_id', 'cat_prest_compte_achat_fk')
                    ->references('id')
                    ->on('plan_comptable')
                    ->onDelete('set null');
                
                $table->index('compte_plan_comptable_achat_id');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('categorie_prestations', function (Blueprint $table) {
            if (Schema::hasColumn('categorie_prestations', 'compte_plan_comptable_achat_id')) {
                $table->dropForeign('cat_prest_compte_achat_fk');
                $table->dropIndex(['compte_plan_comptable_achat_id']);
                $table->dropColumn('compte_plan_comptable_achat_id');
            }
            
            if (Schema::hasColumn('categorie_prestations', 'compte_plan_comptable_vente_id')) {
                $table->dropForeign('cat_prest_compte_vente_fk');
                $table->dropIndex(['compte_plan_comptable_vente_id']);
                $table->dropColumn('compte_plan_comptable_vente_id');
            }
        });
    }
};

