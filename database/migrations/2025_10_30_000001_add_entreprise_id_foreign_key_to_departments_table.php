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
        // Vérifier que les tables existent
        if (!Schema::hasTable('departments') || !Schema::hasTable('entreprises')) {
            return;
        }

        Schema::table('departments', function (Blueprint $table) {
            // Vérifier si la clé étrangère existe déjà
            $foreignKeys = DB::select(
                "SELECT CONSTRAINT_NAME 
                FROM information_schema.KEY_COLUMN_USAGE 
                WHERE TABLE_SCHEMA = DATABASE() 
                AND TABLE_NAME = 'departments' 
                AND COLUMN_NAME = 'entreprise_id' 
                AND REFERENCED_TABLE_NAME = 'entreprises'"
            );

            if (empty($foreignKeys)) {
                $table->foreign("entreprise_id")
                    ->references("id")
                    ->on("entreprises")
                    ->onDelete("cascade");
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('departments', function (Blueprint $table) {
            // Supprimer la clé étrangère si elle existe
            $foreignKeys = DB::select(
                "SELECT CONSTRAINT_NAME 
                FROM information_schema.KEY_COLUMN_USAGE 
                WHERE TABLE_SCHEMA = DATABASE() 
                AND TABLE_NAME = 'departments' 
                AND COLUMN_NAME = 'entreprise_id' 
                AND REFERENCED_TABLE_NAME = 'entreprises'"
            );

            if (!empty($foreignKeys)) {
                $table->dropForeign(['entreprise_id']);
            }
        });
    }
};

