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
        // Vérifier si la table existe avant d'ajouter la colonne
        if (Schema::hasTable('lignes_ecritures_comptables')) {
            Schema::table('lignes_ecritures_comptables', function (Blueprint $table) {
                // Vérifier si la colonne n'existe pas déjà
                if (!Schema::hasColumn('lignes_ecritures_comptables', 'numero_compte')) {
                    $table->string('numero_compte', 50)->nullable()->after('compte_id')->comment('Numéro du compte comptable (code du plan comptable)');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Vérifier si la table existe avant de supprimer la colonne
        if (Schema::hasTable('lignes_ecritures_comptables')) {
            Schema::table('lignes_ecritures_comptables', function (Blueprint $table) {
                // Vérifier si la colonne existe avant de la supprimer
                if (Schema::hasColumn('lignes_ecritures_comptables', 'numero_compte')) {
                    $table->dropColumn('numero_compte');
                }
            });
        }
    }
};
