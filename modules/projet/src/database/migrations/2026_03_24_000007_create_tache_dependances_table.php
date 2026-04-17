<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (\Illuminate\Support\Facades\DB::connection()->getDatabaseName() === config('database.connections.master.database')) { return; }
        Schema::create('tache_dependances', function (Blueprint $table) {
            $table->id();

            $table->foreignId('tache_id')->constrained('taches')->cascadeOnDelete()->comment('Tâche successeur');
            $table->unsignedBigInteger('tache_predecesseur_id')->comment('FK → taches.id (tâche prédécesseur)');

            $table->enum('type', ['finish_to_start', 'start_to_start', 'finish_to_finish', 'start_to_finish'])
                  ->default('finish_to_start');
            $table->smallInteger('decalage_jours')->default(0)->comment('Positif = délai, négatif = chevauchement');

            $table->timestamp('created_at')->useCurrent();

            $table->unique(['tache_id', 'tache_predecesseur_id'], 'tache_dependances_unique');
            $table->index('tache_predecesseur_id');
        });

        Schema::table('tache_dependances', function (Blueprint $table) {
            $table->foreign('tache_predecesseur_id')->references('id')->on('taches')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tache_dependances');
    }
};
