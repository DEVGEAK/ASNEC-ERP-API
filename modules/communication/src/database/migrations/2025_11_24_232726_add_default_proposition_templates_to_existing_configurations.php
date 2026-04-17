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
        // Définir les templates par défaut
        $defaultSubject = 'Proposition Commerciale - {code_opportunite}{code_tiers}';
        $defaultBody = "Bonjour {nom_complet}{raison_sociale},\n\nVeuillez trouver ci-joint notre proposition commerciale.\n\nCordialement";

        // Mettre à jour toutes les configurations existantes avec les templates par défaut
        DB::table('email_configurations')
            ->whereNull('proposition_email_subject')
            ->update([
                'proposition_email_subject' => $defaultSubject,
                'proposition_email_body' => $defaultBody,
                'updated_at' => now()
            ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Optionnellement, remettre à null les valeurs
        DB::table('email_configurations')
            ->update([
                'proposition_email_subject' => null,
                'proposition_email_body' => null,
                'updated_at' => now()
            ]);
    }
};
