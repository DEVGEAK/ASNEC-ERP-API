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
        Schema::table('documents', function (Blueprint $table) {
            $table->foreignId('opportunite_id')->nullable()->after('date_document')->constrained('opportunites')->onDelete('cascade');
            $table->foreignId('lead_id')->nullable()->after('opportunite_id')->constrained('leads')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            $table->dropForeign(['opportunite_id']);
            $table->dropColumn('opportunite_id');
            $table->dropForeign(['lead_id']);
            $table->dropColumn('lead_id');
        });
    }
};
