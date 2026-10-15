<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (\Illuminate\Support\Facades\DB::connection()->getDatabaseName() === config('database.connections.master.database')) { return; }

        if (Schema::hasTable('tickets')) { return; }

        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->string('ref', 30)->unique();
            $table->string('titre', 255);
            $table->text('description')->nullable();

            $table->enum('statut', ['ouvert', 'en_cours', 'en_attente', 'resolu', 'ferme', 'annule'])->default('ouvert');
            $table->enum('priorite', ['critique', 'haute', 'normale', 'basse'])->default('normale');

            $table->foreignId('categorie_id')->nullable()->constrained('ticket_categories')->nullOnDelete();
            $table->foreignId('tiers_id')->nullable()->constrained('tiers')->nullOnDelete();
            $table->foreignId('projet_id')->nullable()->constrained('projets')->nullOnDelete();

            $table->foreignId('cree_par')->constrained('users')->cascadeOnDelete();
            $table->foreignId('assigne_a')->nullable()->constrained('users')->nullOnDelete();

            $table->dateTime('date_echeance')->nullable();
            $table->dateTime('date_resolution')->nullable();
            $table->unsignedInteger('temps_passe')->default(0)->comment('Minutes');

            $table->timestamps();
            $table->softDeletes();

            $table->index('statut');
            $table->index('priorite');
            $table->index('tiers_id');
            $table->index('assigne_a');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tickets');
    }
};
