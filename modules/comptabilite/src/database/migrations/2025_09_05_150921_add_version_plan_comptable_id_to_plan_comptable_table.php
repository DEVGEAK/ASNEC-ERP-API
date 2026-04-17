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
        Schema::table('modele_plan_comptable', function (Blueprint $table) {
            $table->unsignedBigInteger('version_plan_comptable_id')->nullable()->after('parent_id');
            $table->foreign('version_plan_comptable_id')->references('id')->on('version_plan_comptable')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('modele_plan_comptable', function (Blueprint $table) {
            $table->dropForeign(['version_plan_comptable_id']);
            $table->dropColumn('version_plan_comptable_id');
        });
    }
};

