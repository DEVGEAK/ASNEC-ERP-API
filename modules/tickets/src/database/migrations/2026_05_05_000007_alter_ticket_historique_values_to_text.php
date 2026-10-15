<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (\Illuminate\Support\Facades\DB::connection()->getDatabaseName() === config('database.connections.master.database')) { return; }

        if (!Schema::hasTable('ticket_historique')) { return; }

        Schema::table('ticket_historique', function (Blueprint $table) {
            $table->text('ancienne_valeur')->nullable()->change();
            $table->text('nouvelle_valeur')->nullable()->change();
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('ticket_historique')) { return; }

        Schema::table('ticket_historique', function (Blueprint $table) {
            $table->string('ancienne_valeur', 255)->nullable()->change();
            $table->string('nouvelle_valeur', 255)->nullable()->change();
        });
    }
};
