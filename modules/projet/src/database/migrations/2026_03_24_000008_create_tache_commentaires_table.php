<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (\Illuminate\Support\Facades\DB::connection()->getDatabaseName() === config('database.connections.master.database')) { return; }
        Schema::create('tache_commentaires', function (Blueprint $table) {
            $table->id();

            $table->foreignId('tache_id')->constrained('taches')->cascadeOnDelete();
            $table->unsignedBigInteger('user_id')->comment('FK → users.id (auteur)');
            $table->unsignedBigInteger('parent_commentaire_id')->nullable()->comment('FK → tache_commentaires.id (réponse)');

            $table->text('contenu')->comment('Markdown autorisé');
            $table->timestamp('edited_at')->nullable()->comment('Date de dernière modification');

            $table->timestamps();
            $table->softDeletes();

            $table->index('tache_id');
            $table->index('user_id');
            $table->index('parent_commentaire_id');
        });

        // Self-reference FK
        Schema::table('tache_commentaires', function (Blueprint $table) {
            $table->foreign('parent_commentaire_id')->references('id')->on('tache_commentaires')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tache_commentaires');
    }
};
