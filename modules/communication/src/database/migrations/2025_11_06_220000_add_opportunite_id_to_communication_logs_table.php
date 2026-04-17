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
        Schema::table('communication_logs', function (Blueprint $table) {
            if (!Schema::hasColumn('communication_logs', 'opportunite_id')) {
                $table->unsignedBigInteger('opportunite_id')->nullable()->after('lead_id')->comment('Lien vers l\'opportunité');
                $table->foreign('opportunite_id')->references('id')->on('opportunites')->onDelete('set null');
                $table->index('opportunite_id', 'idx_opportunite_communications');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('communication_logs', function (Blueprint $table) {
            if (Schema::hasColumn('communication_logs', 'opportunite_id')) {
                $table->dropIndex('idx_opportunite_communications');
                $table->dropForeign(['opportunite_id']);
                $table->dropColumn('opportunite_id');
            }
        });
    }
};

