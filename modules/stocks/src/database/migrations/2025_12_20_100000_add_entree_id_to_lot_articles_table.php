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
        Schema::table('lot_articles', function (Blueprint $table) {
            $table->unsignedBigInteger('entree_id')->nullable()->after('entree_article_id');
            $table->foreign('entree_id')->references('id')->on('entrees')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('lot_articles', function (Blueprint $table) {
            $table->dropForeign(['entree_id']);
            $table->dropColumn('entree_id');
        });
    }
};
