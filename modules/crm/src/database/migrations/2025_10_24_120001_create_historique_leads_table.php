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
        Schema::create('historique_leads', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('lead_id');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('action_type'); // 'note_created', 'relance_created', 'activite_created', 'contact_created', etc.
            $table->string('entity_type')->nullable(); // 'note', 'relance', 'activite', 'contact'
            $table->unsignedBigInteger('entity_id')->nullable(); // ID de l'entité créée/modifiée
            $table->text('description'); // Description lisible de l'action
            $table->json('metadata')->nullable(); // Données supplémentaires (old/new values, etc.)
            $table->timestamps();

            // Foreign keys
            $table->foreign('lead_id')->references('id')->on('leads')->onDelete('cascade');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('set null');

            // Indexes
            $table->index('lead_id');
            $table->index('created_at');
            $table->index(['lead_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('historique_leads');
    }
};

