<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (\Illuminate\Support\Facades\DB::connection()->getDatabaseName() === config('database.connections.master.database')) { return; }

        if (Schema::hasTable('documents')) { return; }

        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->string('titre', 255);
            $table->string('nom_original', 255);
            $table->string('nom_stockage', 255);
            $table->string('chemin', 500);
            $table->string('mime_type', 100);
            $table->unsignedInteger('taille')->comment('Octets');
            $table->string('module', 60)->nullable()->comment('tickets, projets, crm...');
            $table->string('source_type', 60)->nullable()->comment('ticket, projet, tache...');
            $table->unsignedBigInteger('source_id')->nullable();
            $table->json('tags')->nullable();
            $table->boolean('favori')->default(false);
            $table->boolean('archive')->default(false);
            $table->foreignId('uploaded_by')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['source_type', 'source_id']);
            $table->index('module');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('documents');
    }
};
