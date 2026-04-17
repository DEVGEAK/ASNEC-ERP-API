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
        Schema::create('inventaire_articles', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('inventaire_id');
            $table->unsignedBigInteger('article_id');
            $table->unsignedBigInteger('lot_article_id'); // Référence au lot concerné
            $table->decimal('quantite_theorique', 10, 2)->default(0); // Du système
            $table->decimal('quantite_physique_comptee', 10, 2)->nullable(); // Comptage réel
            $table->decimal('ecart', 10, 2)->default(0); // physique - théorique
            $table->decimal('prix_unitaire', 10, 2)->default(0); // Pour valorisation
            $table->decimal('valeur_ecart', 12, 2)->default(0); // ecart * prix_unitaire
            $table->enum('statut_article', ['EN_ATTENTE', 'CONFORME', 'EXCEDENT', 'DEFICIT', 'NON_COMPTE'])->default('EN_ATTENTE');
            $table->text('observations')->nullable();
            $table->unsignedBigInteger('counted_by')->nullable(); // Qui a compté
            $table->timestamp('counted_at')->nullable();
            $table->timestamps();

            // Clés étrangères
            $table->foreign('inventaire_id')->references('id')->on('inventaires')->onDelete('cascade');
            $table->foreign('article_id')->references('id')->on('articles')->onDelete('cascade');
            $table->foreign('lot_article_id')->references('id')->on('lot_articles')->onDelete('cascade');
            $table->foreign('counted_by')->references('id')->on('users')->onDelete('set null');

            // Index pour les requêtes fréquentes
            $table->index(['inventaire_id', 'article_id']);
            $table->index(['inventaire_id', 'statut_article']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('inventaire_articles');
    }
};