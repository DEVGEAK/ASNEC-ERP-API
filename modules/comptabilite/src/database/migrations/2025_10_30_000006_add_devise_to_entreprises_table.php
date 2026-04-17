<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (\Illuminate\Support\Facades\DB::connection()->getDatabaseName() === config('database.connections.master.database')) { return; }
        Schema::table('entreprises', function (Blueprint $table) {
            $table->enum('devise', ['XAF', 'USD', 'EUR', 'GBP', 'CHF', 'CAD'])->default('XAF')->after('capital_social')->comment('Devise principale de la societe');
        });
    }

    public function down(): void
    {
        Schema::table('entreprises', function (Blueprint $table) {
            $table->dropColumn('devise');
        });
    }
};

