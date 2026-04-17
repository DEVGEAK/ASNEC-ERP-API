<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (\Illuminate\Support\Facades\DB::connection()->getDatabaseName() === config('database.connections.master.database')) { return; }
        Schema::table('activite_crm', function (Blueprint $table) {
            // Flags anti-doublon : empêchent l'envoi du même rappel deux fois
            $table->boolean('rappel_j_moins_1_envoye')
                ->default(false)
                ->after('date_echeance')
                ->comment('Rappel J-1 déjà envoyé');

            $table->boolean('rappel_j_envoye')
                ->default(false)
                ->after('rappel_j_moins_1_envoye')
                ->comment('Rappel du jour déjà envoyé');

            // Index pour la requête du scheduler (statut + flag + date)
            $table->index(['statut', 'rappel_j_envoye', 'date_echeance'],       'activite_rappel_j_idx');
            $table->index(['statut', 'rappel_j_moins_1_envoye', 'date_echeance'], 'activite_rappel_jm1_idx');
        });
    }

    public function down(): void
    {
        Schema::table('activite_crm', function (Blueprint $table) {
            $table->dropIndex('activite_rappel_j_idx');
            $table->dropIndex('activite_rappel_jm1_idx');
            $table->dropColumn(['rappel_j_moins_1_envoye', 'rappel_j_envoye']);
        });
    }
};
