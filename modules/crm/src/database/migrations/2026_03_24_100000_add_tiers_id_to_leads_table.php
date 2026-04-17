<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (\Illuminate\Support\Facades\DB::connection()->getDatabaseName() === config('database.connections.master.database')) { return; }
        Schema::table('leads', function (Blueprint $table) {
            $table->unsignedBigInteger('tiers_id')->nullable()->after('ville_id');
            $table->foreign('tiers_id')->references('id')->on('tiers')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->dropForeign(['tiers_id']);
            $table->dropColumn('tiers_id');
        });
    }
};
