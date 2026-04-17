<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (\Illuminate\Support\Facades\DB::connection()->getDatabaseName() === config('database.connections.master.database')) { return; }
        Schema::table('journaux_comptables', function (Blueprint $table) {
            if (!Schema::hasColumn('journaux_comptables', 'description')) {
                $table->text('description')->nullable()->after('libelle');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('journaux_comptables', function (Blueprint $table) {
            if (Schema::hasColumn('journaux_comptables', 'description')) {
                $table->dropColumn('description');
            }
        });
    }
};
