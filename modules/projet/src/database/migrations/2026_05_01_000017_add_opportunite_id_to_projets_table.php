<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (\Illuminate\Support\Facades\DB::connection()->getDatabaseName() === config('database.connections.master.database')) { return; }
        Schema::table('projets', function (Blueprint $table) {
            $table->unsignedBigInteger('opportunite_id')->nullable()->after('facture_id')->comment('FK → opportunites.id');
            $table->index('opportunite_id');
        });
    }

    public function down(): void
    {
        if (\Illuminate\Support\Facades\DB::connection()->getDatabaseName() === config('database.connections.master.database')) { return; }
        Schema::table('projets', function (Blueprint $table) {
            $table->dropIndex(['opportunite_id']);
            $table->dropColumn('opportunite_id');
        });
    }
};
