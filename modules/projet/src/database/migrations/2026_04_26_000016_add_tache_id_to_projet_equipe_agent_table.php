<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (\Illuminate\Support\Facades\DB::connection()->getDatabaseName() === config('database.connections.master.database')) { return; }

        // Guard : colonne déjà présente (ajout manuel antérieur)
        if (!Schema::hasColumn('prj_equipe_agent', 'tache_id')) {
            Schema::table('prj_equipe_agent', function (Blueprint $table) {
                $table->unsignedBigInteger('tache_id')->nullable()->after('projet_id');
                $table->foreign('tache_id')->references('id')->on('taches')->onDelete('cascade');
            });
        }
    }

    public function down(): void
    {
        if (\Illuminate\Support\Facades\DB::connection()->getDatabaseName() === config('database.connections.master.database')) { return; }

        if (Schema::hasColumn('prj_equipe_agent', 'tache_id')) {
            Schema::table('prj_equipe_agent', function (Blueprint $table) {
                $table->dropForeign(['tache_id']);
                $table->dropColumn('tache_id');
            });
        }
    }
};
