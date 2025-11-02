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
        // Laravel génère des noms de contraintes selon le pattern : {table}_{column}_foreign
        // Supprimer l'ancienne clé étrangère qui référence users
        DB::statement('ALTER TABLE leads_agents DROP FOREIGN KEY leads_agents_agent_id_foreign');
        
        // Créer la nouvelle clé étrangère qui référence agents
        DB::statement('ALTER TABLE leads_agents ADD CONSTRAINT leads_agents_agent_id_foreign 
                       FOREIGN KEY (agent_id) REFERENCES agents(id) ON DELETE CASCADE');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Supprimer la clé étrangère vers agents
        DB::statement('ALTER TABLE leads_agents DROP FOREIGN KEY leads_agents_agent_id_foreign');
        
        // Restaurer l'ancienne clé étrangère vers users
        DB::statement('ALTER TABLE leads_agents ADD CONSTRAINT leads_agents_agent_id_foreign 
                       FOREIGN KEY (agent_id) REFERENCES users(id) ON DELETE CASCADE');
    }
};
