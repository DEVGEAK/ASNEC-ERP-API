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
        Schema::table('factures', function (Blueprint $table) {
            // Ajouter la colonne tag après tiers_id
            $table->enum('tag', ['client', 'fournisseur'])->nullable()->after('tiers_id')->comment('Type de facture: client ou fournisseur');

            // Ajouter un index pour améliorer les performances de filtrage
            $table->index('tag');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('factures', function (Blueprint $table) {
            // Supprimer l'index et la colonne
            $table->dropIndex(['tag']);
            $table->dropColumn('tag');
        });
    }
};
