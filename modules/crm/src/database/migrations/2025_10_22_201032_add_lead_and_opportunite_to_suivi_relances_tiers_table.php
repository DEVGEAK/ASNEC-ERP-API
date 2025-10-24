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
        Schema::table('suivi_relances_tiers', function (Blueprint $table) {
            // Supprimer la contrainte de clé étrangère existante sur tiers_id
            $table->dropForeign(['tiers_id']);
            $table->dropIndex(['tiers_id']);

            // Modifier tiers_id pour qu'il soit nullable
            $table->unsignedBigInteger('tiers_id')->nullable()->change();

            // Ajouter les colonnes lead_id et opportunite_id
            $table->unsignedBigInteger('lead_id')->nullable()->after('tiers_id');
            $table->unsignedBigInteger('opportunite_id')->nullable()->after('lead_id');

            // Recréer la clé étrangère sur tiers_id (nullable maintenant)
            $table->foreign('tiers_id')->references('id')->on('tiers')->onDelete('cascade');

            // Ajouter les clés étrangères pour lead_id et opportunite_id
            $table->foreign('lead_id')->references('id')->on('leads')->onDelete('cascade');
            $table->foreign('opportunite_id')->references('id')->on('opportunites')->onDelete('cascade');

            // Ajouter les index pour optimiser les recherches
            $table->index('tiers_id');
            $table->index('lead_id');
            $table->index('opportunite_id');
            $table->index(['lead_id', 'statut']);
            $table->index(['opportunite_id', 'statut']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('suivi_relances_tiers', function (Blueprint $table) {
            // Supprimer les clés étrangères
            $table->dropForeign(['lead_id']);
            $table->dropForeign(['opportunite_id']);
            $table->dropForeign(['tiers_id']);

            // Supprimer les index
            $table->dropIndex(['lead_id']);
            $table->dropIndex(['opportunite_id']);
            $table->dropIndex(['lead_id', 'statut']);
            $table->dropIndex(['opportunite_id', 'statut']);

            // Supprimer les colonnes
            $table->dropColumn(['lead_id', 'opportunite_id']);

            // Remettre tiers_id en NOT NULL
            $table->unsignedBigInteger('tiers_id')->nullable(false)->change();

            // Recréer la clé étrangère sur tiers_id
            $table->foreign('tiers_id')->references('id')->on('tiers')->onDelete('cascade');
            $table->index('tiers_id');
        });
    }
};

