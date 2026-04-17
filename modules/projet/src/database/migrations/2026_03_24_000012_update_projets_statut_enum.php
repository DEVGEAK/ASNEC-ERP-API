<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (\Illuminate\Support\Facades\DB::connection()->getDatabaseName() === config('database.connections.master.database')) { return; }
        // Mise à jour de l'enum statut : brouillon→planifie, actif→en_cours
        DB::statement("ALTER TABLE projets MODIFY COLUMN statut ENUM('planifie','en_cours','en_pause','termine','annule') NOT NULL DEFAULT 'planifie'");

        // Migrer les données existantes
        DB::statement("UPDATE projets SET statut = 'planifie' WHERE statut = 'brouillon'");
        DB::statement("UPDATE projets SET statut = 'en_cours'  WHERE statut = 'actif'");
    }

    public function down(): void
    {
        DB::statement("UPDATE projets SET statut = 'brouillon' WHERE statut = 'planifie'");
        DB::statement("UPDATE projets SET statut = 'actif'     WHERE statut = 'en_cours'");
        DB::statement("ALTER TABLE projets MODIFY COLUMN statut ENUM('brouillon','actif','en_pause','termine','annule') NOT NULL DEFAULT 'brouillon'");
    }
};
