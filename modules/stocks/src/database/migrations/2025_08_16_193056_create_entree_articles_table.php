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
        Schema::create('entree_articles', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('entree_id');
            $table->unsignedBigInteger('article_id');
            $table->decimal('quantite_recu', 10, 2);
            $table->decimal('quantite_restant', 10, 2);

            $table->foreign('entree_id')
                ->references('id')->on('entrees')
                ->onDelete('cascade');

            $table->foreign('article_id')
                ->references('id')->on('articles')
                ->onDelete('cascade');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('entree_articles');
    }
};
