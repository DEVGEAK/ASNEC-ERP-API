<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (\Illuminate\Support\Facades\DB::connection()->getDatabaseName() === config('database.connections.master.database')) { return; }

        Schema::table('prj_equipe_agent', function (Blueprint $table) {
            $table->string('qualification')->nullable()->after('role_projet');
            $table->text('description')->nullable()->after('qualification');
            $table->string('statut')->default('actif')->after('description'); // actif, inactif, en_attente
        });
    }

    public function down(): void
    {
        if (\Illuminate\Support\Facades\DB::connection()->getDatabaseName() === config('database.connections.master.database')) { return; }

        Schema::table('prj_equipe_agent', function (Blueprint $table) {
            $table->dropColumn(['qualification', 'description', 'statut']);
        });
    }
};
