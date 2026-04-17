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
        // Vérifier si la table existe et si la colonne n'existe pas déjà
        if (!Schema::hasTable('plan_comptable')) {
            return; // La table sera créée par la migration de création avec cette colonne
        }

        Schema::table('plan_comptable', function (Blueprint $table) {
            // Vérifier si la colonne existe déjà
            if (!Schema::hasColumn('plan_comptable', 'version_plan_comptable_id')) {
                $table->unsignedBigInteger('version_plan_comptable_id')->nullable()->after('parent_id');
            }
        });

        // Ajouter la clé étrangère si elle n'existe pas
        if (Schema::hasTable('version_plan_comptable')) {
            $foreignKeys = DB::select("
                SELECT CONSTRAINT_NAME 
                FROM information_schema.KEY_COLUMN_USAGE 
                WHERE TABLE_SCHEMA = DATABASE() 
                AND TABLE_NAME = 'plan_comptable' 
                AND COLUMN_NAME = 'version_plan_comptable_id' 
                AND REFERENCED_TABLE_NAME IS NOT NULL
            ");
            
            if (empty($foreignKeys)) {
                Schema::table('plan_comptable', function (Blueprint $table) {
                    $table->foreign('version_plan_comptable_id')->references('id')->on('version_plan_comptable')->onDelete('set null');
                });
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('plan_comptable') && Schema::hasColumn('plan_comptable', 'version_plan_comptable_id')) {
            Schema::table('plan_comptable', function (Blueprint $table) {
                // Supprimer la clé étrangère si elle existe
                $foreignKeys = DB::select("
                    SELECT CONSTRAINT_NAME 
                    FROM information_schema.KEY_COLUMN_USAGE 
                    WHERE TABLE_SCHEMA = DATABASE() 
                    AND TABLE_NAME = 'plan_comptable' 
                    AND COLUMN_NAME = 'version_plan_comptable_id' 
                    AND REFERENCED_TABLE_NAME = 'version_plan_comptable'
                ");
                
                if (!empty($foreignKeys)) {
                    $table->dropForeign(['version_plan_comptable_id']);
                }
                $table->dropColumn('version_plan_comptable_id');
            });
        }
    }
};
