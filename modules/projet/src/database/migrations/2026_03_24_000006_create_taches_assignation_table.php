<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (\Illuminate\Support\Facades\DB::connection()->getDatabaseName() === config('database.connections.master.database')) { return; }
        Schema::create('taches_assignation', function (Blueprint $table) {
            $table->id();

            $table->foreignId('tache_id')->constrained('taches')->cascadeOnDelete();
            $table->unsignedBigInteger('user_id')->comment('FK → users.id (assigné)');
            $table->unsignedBigInteger('assigned_by')->comment('FK → users.id (qui a assigné)');
            $table->timestamp('assigned_at')->useCurrent();

            $table->timestamps();

            $table->unique(['tache_id', 'user_id'], 'taches_assignation_unique');
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('taches_assignation');
    }
};
