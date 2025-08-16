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
        Schema::create('commande_articles', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('commande_id');
            $table->unsignedBigInteger('article_id');
            $table->decimal('quantite_commandee', 10, 2);
            $table->decimal('quantite_recu', 10, 2)->default(0);
            $table->decimal('prix_unitaire', 10, 2)->nullable(); // Prix négocié
            $table->string('unite_mesure', 20);
            $table->boolean('livraison_partielle')->default(false);
            $table->timestamps();
            
            $table->foreign('commande_id')->references('id')->on('commandes')->onDelete('cascade');
            $table->foreign('article_id')->references('id')->on('articles');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('commande_articles');
    }
};