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
        // Modifier l'enum type_position dans MySQL
        DB::statement("ALTER TABLE positions_fiscales MODIFY COLUMN type_position ENUM('nationale', 'export', 'cemac', 'import', 'intracommunautaire') NOT NULL COMMENT 'Type de position fiscale'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Revenir à l'ancien enum (client, fournisseur, mixte)
        DB::statement("ALTER TABLE positions_fiscales MODIFY COLUMN type_position ENUM('client', 'fournisseur', 'mixte') NOT NULL COMMENT 'Type d\'application'");
    }
};