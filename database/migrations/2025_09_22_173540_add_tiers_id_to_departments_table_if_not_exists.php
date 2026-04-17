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
        Schema::table('departments', function (Blueprint $table) {
            // Vérifier si la colonne n'existe pas déjà
            if (!Schema::hasColumn('departments', 'tiers_id')) {
                $table->unsignedBigInteger('tiers_id')->nullable()->after('parent_id');
                $table->foreign('tiers_id')->references('id')->on('tiers')->onDelete('set null');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('departments', function (Blueprint $table) {
            if (Schema::hasColumn('departments', 'tiers_id')) {
                $table->dropForeign(['tiers_id']);
                $table->dropColumn('tiers_id');
            }
        });
    }
};
