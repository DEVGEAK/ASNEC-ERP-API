<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (\Illuminate\Support\Facades\DB::connection()->getDatabaseName() === config('database.connections.master.database')) { return; }
        // MySQL : modifier l'enum pour ajouter les nouveaux types
        DB::statement("ALTER TABLE crm_equipes MODIFY COLUMN type ENUM('commerciale', 'assistant', 'developpeur', 'crm', 'projet') NOT NULL DEFAULT 'commerciale'");
    }

    public function down(): void
    {
        // Revenir aux types CRM uniquement (en remplaçant les nouvelles valeurs par 'commerciale')
        DB::statement("UPDATE crm_equipes SET type = 'commerciale' WHERE type IN ('projet')");
        DB::statement("ALTER TABLE crm_equipes MODIFY COLUMN type ENUM('commerciale', 'assistant', 'developpeur') NOT NULL DEFAULT 'commerciale'");
    }
};
