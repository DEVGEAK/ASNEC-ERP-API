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
            $table->unsignedBigInteger('entree_article_id')->nullable()->after('entrepot_id');
            $table->foreign('entree_article_id')->references('id')->on('entree_articles')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('lot_articles', function (Blueprint $table) {
            $table->dropForeign(['entree_article_id']);
            $table->dropColumn('entree_article_id');
        });
    }
};