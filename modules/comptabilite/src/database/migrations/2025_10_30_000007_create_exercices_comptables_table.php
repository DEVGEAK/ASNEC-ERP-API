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
        Schema::create('exercices_comptables', function (Blueprint $table) {
            $table->id();
            $table->foreignId('entreprise_id')->constrained('entreprises')->onDelete('cascade');
            $table->integer('numero_exercice'); // Année (ex: 2026)
            $table->string('code_exercice', 20)->unique(); // Ex: EX-2026
            $table->string('libelle', 100);
            $table->date('date_debut');
            $table->date('date_fin');
            $table->integer('duree_mois'); // 12 ou 18
            $table->foreignId('devise_id')->constrained('devises')->onDelete('restrict');
            $table->enum('statut', ['ouvert', 'cloture', 'en_cours_de_cloture'])->default('ouvert');
            $table->boolean('est_exercice_courant')->default(false);
            $table->foreignId('exercice_precedent_id')->nullable()->constrained('exercices_comptables')->onDelete('set null');
            $table->datetime('date_reprise_soldes')->nullable();
            $table->foreignId('repris_par')->nullable()->constrained('users')->onDelete('set null');
            $table->dateTime('date_ouverture')->nullable();
            $table->dateTime('date_cloture')->nullable();
            $table->foreignId('ouvert_par')->nullable()->constrained('users')->onDelete('set null');
            $table->foreignId('cloture_par')->nullable()->constrained('users')->onDelete('set null');
            $table->boolean('verrouille')->default(false);
            $table->dateTime('date_verrouillage')->nullable();
            $table->text('commentaire')->nullable();
            $table->timestamps();

            // Index pour optimiser les requêtes
            $table->index(['entreprise_id', 'numero_exercice']);
            $table->index(['entreprise_id', 'est_exercice_courant']);
            $table->index('statut');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('exercices_comptables');
    }
};

