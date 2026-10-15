<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDatabaseName() === config('database.connections.master.database')) { return; }
        Schema::table('tickets', function (Blueprint $table) {
            $table->unsignedBigInteger('equipe_id')->nullable()->after('projet_id');
            $table->foreign('equipe_id')->references('id')->on('crm_equipes')->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropForeign(['equipe_id']);
            $table->dropColumn('equipe_id');
        });
    }
};
