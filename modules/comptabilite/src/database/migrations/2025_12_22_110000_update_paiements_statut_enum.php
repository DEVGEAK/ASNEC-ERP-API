<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (\Illuminate\Support\Facades\DB::connection()->getDatabaseName() === config('database.connections.master.database')) { return; }
        // Modifier ENUM existant pour inclure tous les statuts
        DB::statement("
            ALTER TABLE paiements 
            MODIFY COLUMN etat ENUM(
                'brouillon',
                'actif',
                'partiel', 
                'reconcilie',
                'impute',
                'rembourse',
                'valide',
                'envoye',
                'annule'
            ) NOT NULL DEFAULT 'brouillon'
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Revenir à l'ENUM original
        DB::statement("
            ALTER TABLE paiements 
            MODIFY COLUMN etat ENUM(
                'brouillon',
                'reconcilie',
                'valide',
                'envoye'
            ) NOT NULL DEFAULT 'brouillon'
        ");
    }
};
