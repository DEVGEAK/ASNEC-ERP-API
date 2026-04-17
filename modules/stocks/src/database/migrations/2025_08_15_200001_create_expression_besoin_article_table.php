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
        Schema::create('expression_besoin_article', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('expression_besoin_id');
            $table->unsignedBigInteger('article_id');
            $table->decimal('quantite_demandee', 10, 2);
            $table->decimal('quantite_approuvee', 10, 2)->nullable();
            $table->decimal('quantite_livree', 10, 2)->default(0);
            $table->decimal('quantite_restante', 10, 2)->default(0);
            $table->string('unite_mesure', 20)->nullable();
            $table->text('justification')->nullable();
            $table->enum('statut', ['EN_ATTENTE', 'APPROUVEE', 'REJETEE', 'SATISFAITE', 'PARTIELLEMENT_SATISFAITE'])->default('EN_ATTENTE');
            $table->text('commentaire_approbation')->nullable();
            $table->unsignedBigInteger('approbateur_id')->nullable();
            $table->timestamps();

            $table->foreign('expression_besoin_id')->references('id')->on('expression_besoins')->onDelete('cascade');
            $table->foreign('article_id')->references('id')->on('articles');
            $table->foreign('approbateur_id')->references('id')->on('users');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('expression_besoin_article');
    }
};
