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
        Schema::table('entree_articles', function (Blueprint $table) {
            $table->date('date_peremption')->nullable()->after('quantite_restant');
            $table->date('date_fabrication')->nullable()->after('date_peremption');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('entree_articles', function (Blueprint $table) {
            $table->dropColumn(['date_peremption', 'date_fabrication']);
        });
    }
};