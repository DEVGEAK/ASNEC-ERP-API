<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (\Illuminate\Support\Facades\DB::connection()->getDatabaseName() === config('database.connections.master.database')) { return; }
        Schema::create('projet_equipe_agent', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('projet_id');
            $table->unsignedBigInteger('equipe_id');
            $table->unsignedBigInteger('agent_id')->nullable();
            $table->string('role_projet')->nullable();
            $table->timestamps();

            $table->foreign('projet_id')->references('id')->on('projets')->onDelete('cascade');
            $table->foreign('equipe_id')->references('id')->on('equipes')->onDelete('cascade');
            $table->foreign('agent_id')->references('id')->on('agents')->onDelete('cascade');

            // Un agent ne peut être assigné qu'une seule fois par projet+équipe
            $table->unique(['projet_id', 'equipe_id', 'agent_id'], 'projet_equipe_agent_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('projet_equipe_agent');
    }
};
