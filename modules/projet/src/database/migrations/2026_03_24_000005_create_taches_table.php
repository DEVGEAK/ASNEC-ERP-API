<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (\Illuminate\Support\Facades\DB::connection()->getDatabaseName() === config('database.connections.master.database')) { return; }
        Schema::create('taches', function (Blueprint $table) {
            $table->id();

            $table->foreignId('projet_id')->constrained('projets')->cascadeOnDelete();
            $table->foreignId('phase_id')->nullable()->constrained('phases')->nullOnDelete();
            $table->unsignedBigInteger('parent_tache_id')->nullable()->comment('FK → taches.id — profondeur max 1 niveau');
            $table->unsignedBigInteger('created_by')->comment('FK → users.id');

            $table->string('titre', 255);
            $table->text('description')->nullable();
            $table->enum('statut', ['a_faire', 'en_cours', 'en_revue', 'terminee', 'bloquee'])->default('a_faire');
            $table->enum('priorite', ['basse', 'normale', 'haute', 'urgente'])->default('normale');

            $table->date('date_debut')->nullable();
            $table->date('date_echeance')->nullable();
            $table->smallInteger('duree_estimee')->unsigned()->nullable()->comment('Durée estimée en minutes');
            $table->smallInteger('duree_reelle')->unsigned()->nullable()->comment('Calculée depuis les saisies de temps');
            $table->smallInteger('ordre')->unsigned()->default(0)->comment('Position dans la liste');

            $table->timestamp('completed_at')->nullable()->comment('Date de passage en statut terminee');
            $table->timestamps();
            $table->softDeletes();

            $table->index('projet_id');
            $table->index('phase_id');
            $table->index('parent_tache_id');
            $table->index('statut');
            $table->index('date_echeance');
        });

        // Self-reference FK
        Schema::table('taches', function (Blueprint $table) {
            $table->foreign('parent_tache_id')->references('id')->on('taches')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('taches');
    }
};
