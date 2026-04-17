<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (\Illuminate\Support\Facades\DB::connection()->getDatabaseName() === config('database.connections.master.database')) { return; }
        // 1. Élargir l'enum pour accepter les anciennes ET les nouvelles valeurs
        DB::statement("ALTER TABLE tiers MODIFY COLUMN type_personne ENUM('PHYSIQUE', 'MORALE', 'Entreprise', 'Organisation', 'Particulier') DEFAULT 'MORALE'");

        // 2. Convertir les données existantes vers les nouvelles valeurs
        DB::table('tiers')->where('type_personne', 'PHYSIQUE')->update(['type_personne' => 'Particulier']);
        DB::table('tiers')->where('type_personne', 'MORALE')->update(['type_personne' => 'Entreprise']);

        // 3. Restreindre l'enum aux nouvelles valeurs uniquement
        DB::statement("ALTER TABLE tiers MODIFY COLUMN type_personne ENUM('Entreprise', 'Organisation', 'Particulier') DEFAULT 'Entreprise'");
    }

    public function down(): void
    {
        // Remettre l'ancienne définition (sans Organisation car elle n'existait pas)
        DB::statement("ALTER TABLE tiers MODIFY COLUMN type_personne ENUM('PHYSIQUE', 'MORALE', 'Entreprise', 'Organisation', 'Particulier') DEFAULT 'MORALE'");

        // Reconvertir vers les anciennes valeurs
        DB::table('tiers')->where('type_personne', 'Particulier')->update(['type_personne' => 'PHYSIQUE']);
        DB::table('tiers')->where('type_personne', 'Entreprise')->update(['type_personne' => 'MORALE']);
        DB::table('tiers')->where('type_personne', 'Organisation')->update(['type_personne' => 'MORALE']);

        // Retirer les nouvelles valeurs de l'enum
        DB::statement("ALTER TABLE tiers MODIFY COLUMN type_personne ENUM('PHYSIQUE', 'MORALE') DEFAULT 'MORALE'");
    }
};
