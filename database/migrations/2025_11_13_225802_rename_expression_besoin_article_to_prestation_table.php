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
        // Supprimer d'abord la contrainte de clé étrangère avant de renommer la table
        Schema::table('expression_besoin_article', function (Blueprint $table) {
            $table->dropForeign(['article_id']);
        });

        // Renommer la table
        Schema::rename('expression_besoin_article', 'expression_besoin_prestation');

        // Renommer la colonne article_id en prestation_id
        Schema::table('expression_besoin_prestation', function (Blueprint $table) {
            // Renommer la colonne
            $table->renameColumn('article_id', 'prestation_id');

            // Ajouter la nouvelle contrainte de clé étrangère
            $table->foreign('prestation_id')->references('id')->on('prestations');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Renommer prestation_id en article_id
        Schema::table('expression_besoin_prestation', function (Blueprint $table) {
            // Supprimer la contrainte de clé étrangère
            $table->dropForeign(['prestation_id']);

            // Renommer la colonne
            $table->renameColumn('prestation_id', 'article_id');

            // Ajouter la contrainte de clé étrangère d'origine
            $table->foreign('article_id')->references('id')->on('articles');
        });

        // Renommer la table
        Schema::rename('expression_besoin_prestation', 'expression_besoin_article');
    }
};
