<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (\Illuminate\Support\Facades\DB::connection()->getDatabaseName() === config('database.connections.master.database')) { return; }
        // Vérifier si la table existe
        if (!Schema::hasTable('taxes')) {
            return; // La table sera créée par la migration de création avec le champ parent_id déjà inclus
        }

        // Vérifier si la colonne parent_id existe déjà
        if (!Schema::hasColumn('taxes', 'parent_id')) {
            Schema::table('taxes', function (Blueprint $table) {
                $table->unsignedBigInteger('parent_id')->nullable()->after('type_taxe_id');
            });
        }

        // Vérifier si la colonne taux_applicable_parent existe déjà
        if (!Schema::hasColumn('taxes', 'taux_applicable_parent')) {
            Schema::table('taxes', function (Blueprint $table) {
                $table->decimal('taux_applicable_parent', 5, 2)->nullable()->after('taux');
            });
        }

        // Ajouter la clé étrangère si elle n'existe pas
        if (Schema::hasTable('taxes') && Schema::hasColumn('taxes', 'parent_id')) {
            // Vérifier si la clé étrangère existe déjà
            $foreignKeys = DB::select("
                SELECT CONSTRAINT_NAME 
                FROM information_schema.KEY_COLUMN_USAGE 
                WHERE TABLE_SCHEMA = DATABASE() 
                AND TABLE_NAME = 'taxes' 
                AND COLUMN_NAME = 'parent_id' 
                AND REFERENCED_TABLE_NAME = 'taxes'
            ");
            
            if (empty($foreignKeys)) {
                Schema::table('taxes', function (Blueprint $table) {
                    $table->foreign('parent_id')->references('id')->on('taxes')->onDelete('set null');
                });
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('taxes')) {
            Schema::table('taxes', function (Blueprint $table) {
                // Supprimer la clé étrangère si elle existe
                $foreignKeys = DB::select("
                    SELECT CONSTRAINT_NAME 
                    FROM information_schema.KEY_COLUMN_USAGE 
                    WHERE TABLE_SCHEMA = DATABASE() 
                    AND TABLE_NAME = 'taxes' 
                    AND COLUMN_NAME = 'parent_id' 
                    AND REFERENCED_TABLE_NAME = 'taxes'
                ");
                
                if (!empty($foreignKeys)) {
                    $table->dropForeign(['parent_id']);
                }
                
                if (Schema::hasColumn('taxes', 'parent_id')) {
                    $table->dropColumn('parent_id');
                }
                if (Schema::hasColumn('taxes', 'taux_applicable_parent')) {
                    $table->dropColumn('taux_applicable_parent');
                }
            });
        }
    }
};
