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
        Schema::table('suivi_relances_tiers', function (Blueprint $table) {
            // Vérifier et ajouter lead_id si elle n'existe pas
            if (!Schema::hasColumn('suivi_relances_tiers', 'lead_id')) {
                $table->unsignedBigInteger('lead_id')->nullable()->after('tiers_id');
                $table->foreign('lead_id')->references('id')->on('leads')->onDelete('cascade');
            }

            // Vérifier et ajouter opportunite_id si elle n'existe pas
            if (!Schema::hasColumn('suivi_relances_tiers', 'opportunite_id')) {
                $table->unsignedBigInteger('opportunite_id')->nullable()->after('lead_id');
                $table->foreign('opportunite_id')->references('id')->on('opportunites')->onDelete('cascade');
            }
        });

        // Modifier tiers_id pour qu'il soit nullable
        Schema::table('suivi_relances_tiers', function (Blueprint $table) {
            $table->unsignedBigInteger('tiers_id')->nullable()->change();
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
