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
            // Champs TVA (références vers taux_tva)
            $table->foreignId('taux_tva_vente_id')
                ->nullable()
                ->constrained('taux_tva')
                ->onDelete('set null')
                ->comment('Taux de TVA pour les ventes');
            
            $table->foreignId('taux_tva_achat_id')
                ->nullable()
                ->constrained('taux_tva')
                ->onDelete('set null')
                ->comment('Taux de TVA pour les achats');
            
            // Champs Plan Comptable (références vers plan_comptable)
            $table->unsignedBigInteger('compte_plan_comptable_vente_id')
                ->nullable()
                ->comment('Compte comptable pour les ventes');
            
            $table->foreign('compte_plan_comptable_vente_id')
                ->references('id')
                ->on('plan_comptable')
                ->onDelete('set null');
            
            $table->unsignedBigInteger('compte_plan_comptable_achat_id')
                ->nullable()
                ->comment('Compte comptable pour les achats');
            
            $table->foreign('compte_plan_comptable_achat_id')
                ->references('id')
                ->on('plan_comptable')
                ->onDelete('set null');
            
            // Index pour améliorer les performances
            $table->index('taux_tva_vente_id');
            $table->index('taux_tva_achat_id');
            $table->index('compte_plan_comptable_vente_id');
            $table->index('compte_plan_comptable_achat_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('categorie_prestations', function (Blueprint $table) {
            // Supprimer les index d'abord
            $table->dropIndex(['taux_tva_vente_id']);
            $table->dropIndex(['taux_tva_achat_id']);
            $table->dropIndex(['compte_plan_comptable_vente_id']);
            $table->dropIndex(['compte_plan_comptable_achat_id']);
            
            // Supprimer les foreign keys
            $table->dropForeign(['taux_tva_vente_id']);
            $table->dropForeign(['taux_tva_achat_id']);
            $table->dropForeign(['compte_plan_comptable_vente_id']);
            $table->dropForeign(['compte_plan_comptable_achat_id']);
            
            // Supprimer les colonnes
            $table->dropColumn([
                'taux_tva_vente_id',
                'taux_tva_achat_id',
                'compte_plan_comptable_vente_id',
                'compte_plan_comptable_achat_id'
            ]);
        });
    }
};
