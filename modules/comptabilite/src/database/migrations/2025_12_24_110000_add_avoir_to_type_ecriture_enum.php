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
        // Modifier ENUM existant pour inclure 'avoir'
        DB::statement("
            ALTER TABLE ecritures_comptables 
            MODIFY COLUMN type_ecriture ENUM(
                'facture',
                'paiement',
                'avoir'
            ) NULL COMMENT 'Type d\'écriture : facture, paiement ou avoir'
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Revenir à l'ENUM original sans 'avoir'
        DB::statement("
            ALTER TABLE ecritures_comptables 
            MODIFY COLUMN type_ecriture ENUM(
                'facture',
                'paiement'
            ) NULL COMMENT 'Type d\'écriture : facture ou paiement'
        ");
    }
};
