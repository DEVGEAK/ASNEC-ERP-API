<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (\Illuminate\Support\Facades\DB::connection()->getDatabaseName() === config('database.connections.master.database')) { return; }
        Schema::table('suivi_relances_tiers', function (Blueprint $table) {
            $table->boolean('rappel_ponctuel_envoye')
                ->default(false)
                ->after('rappel_j_envoye')
                ->comment('Rappel à l\'heure exacte de la relance déjà envoyé');
        });
    }

    public function down(): void
    {
        if (\Illuminate\Support\Facades\DB::connection()->getDatabaseName() === config('database.connections.master.database')) { return; }
        Schema::table('suivi_relances_tiers', function (Blueprint $table) {
            $table->dropColumn('rappel_ponctuel_envoye');
        });
    }
};
