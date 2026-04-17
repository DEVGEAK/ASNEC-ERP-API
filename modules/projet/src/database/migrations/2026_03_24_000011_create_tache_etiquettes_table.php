<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (\Illuminate\Support\Facades\DB::connection()->getDatabaseName() === config('database.connections.master.database')) { return; }
        Schema::create('tache_etiquettes', function (Blueprint $table) {
            $table->foreignId('tache_id')->constrained('taches')->cascadeOnDelete();
            $table->foreignId('etiquette_id')->constrained('projet_etiquettes')->cascadeOnDelete();

            $table->primary(['tache_id', 'etiquette_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tache_etiquettes');
    }
};
