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
        if (Schema::hasTable('facture_prestations')) {
            Schema::table('facture_prestations', function (Blueprint $table) {
                if (!Schema::hasColumn('facture_prestations', 'compte_comptable_id')) {
                    $table->unsignedBigInteger('compte_comptable_id')->nullable()->after('montant_prestation')->comment('Compte comptable sélectionné pour cette prestation - FK vers plan_comptable');
                    
                    // Ajouter la clé étrangère si la table plan_comptable existe
                    if (Schema::hasTable('plan_comptable')) {
                        $table->foreign('compte_comptable_id')->references('id')->on('plan_comptable')->onDelete('set null');
                    }
                    
                    // Index pour améliorer les performances
                    $table->index('compte_comptable_id', 'compte_comptable');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('facture_prestations')) {
            Schema::table('facture_prestations', function (Blueprint $table) {
                if (Schema::hasColumn('facture_prestations', 'compte_comptable_id')) {
                    if (Schema::hasTable('plan_comptable')) {
                        $table->dropForeign(['compte_comptable_id']);
                    }
                    $table->dropIndex('compte_comptable');
                    $table->dropColumn('compte_comptable_id');
                }
            });
        }
    }
};
