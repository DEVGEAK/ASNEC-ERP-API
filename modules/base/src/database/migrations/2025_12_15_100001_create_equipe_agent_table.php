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
        Schema::create('crm_equipe_agent', function (Blueprint $table) {
            $table->id();
            $table->foreignId('equipe_id')->constrained('crm_equipes')->onDelete('cascade');
            $table->foreignId('agent_id')->constrained('agents')->onDelete('cascade');
            $table->string('role_equipe')->nullable()->comment('Chef d\'équipe, Membre, etc.');
            $table->timestamps();

            // Éviter les doublons
            $table->unique(['equipe_id', 'agent_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('crm_equipe_agent');
    }
};
