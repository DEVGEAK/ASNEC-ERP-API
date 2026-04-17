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
        Schema::create('sortie_articles', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('sortie_id');
            $table->unsignedBigInteger('article_id');
            $table->decimal('quantite_sortie', 10, 2);
            $table->decimal('prix_unitaire', 12, 2)->default(0);
            $table->decimal('prix_total', 12, 2)->default(0);
            $table->text('observations')->nullable();
            $table->timestamps();

            // Clés étrangères
            $table->foreign('sortie_id')->references('id')->on('sorties')->onDelete('cascade');
            $table->foreign('article_id')->references('id')->on('articles')->onDelete('cascade');
            
            // Index pour optimiser les requêtes
            $table->index(['sortie_id', 'article_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sortie_articles');
    }
};