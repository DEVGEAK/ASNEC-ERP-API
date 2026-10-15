<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDatabaseName() === config('database.connections.master.database')) { return; }
        DB::statement("ALTER TABLE crm_equipes MODIFY COLUMN type ENUM('commerciale', 'assistant', 'developpeur', 'crm', 'projet', 'support') NOT NULL DEFAULT 'commerciale'");
    }

    public function down(): void
    {
        DB::statement("UPDATE crm_equipes SET type = 'commerciale' WHERE type = 'support'");
        DB::statement("ALTER TABLE crm_equipes MODIFY COLUMN type ENUM('commerciale', 'assistant', 'developpeur', 'crm', 'projet') NOT NULL DEFAULT 'commerciale'");
    }
};
