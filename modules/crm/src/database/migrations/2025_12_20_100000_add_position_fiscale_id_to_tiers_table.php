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
        if (Schema::hasTable('tiers')) {
            Schema::table('tiers', function (Blueprint $table) {
                // Vérifier si la colonne n'existe pas déjà
                if (!Schema::hasColumn('tiers', 'position_fiscale_id')) {
                    // Ajouter la colonne position_fiscale_id
                    $table->foreignId('position_fiscale_id')
                        ->nullable()
                        ->after('compte_fournisseur_id')
                        ->constrained('positions_fiscales')
                        ->onDelete('set null')
                        ->comment('Position fiscale associée au tiers');
                    
                    // Index pour améliorer les performances
                    $table->index('position_fiscale_id');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('tiers')) {
            Schema::table('tiers', function (Blueprint $table) {
                if (Schema::hasColumn('tiers', 'position_fiscale_id')) {
                    // Supprimer la clé étrangère si elle existe
                    $foreignKeys = \DB::select(
                        "SELECT CONSTRAINT_NAME FROM information_schema.TABLE_CONSTRAINTS
                        WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND CONSTRAINT_TYPE = 'FOREIGN KEY' 
                        AND CONSTRAINT_NAME LIKE '%tiers_position_fiscale_id_foreign%'",
                        [\DB::connection()->getDatabaseName(), 'tiers']
                    );

                    foreach ($foreignKeys as $fk) {
                        $table->dropForeign([$fk->CONSTRAINT_NAME]);
                    }
                    
                    // Supprimer l'index
                    $table->dropIndex(['position_fiscale_id']);
                    
                    // Supprimer la colonne
                    $table->dropColumn('position_fiscale_id');
                }
            });
        }
    }
};

