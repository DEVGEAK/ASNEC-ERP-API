<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (\Illuminate\Support\Facades\DB::connection()->getDatabaseName() === config('database.connections.master.database')) { return; }
        Schema::create('tache_fichier', function (Blueprint $table) {
            $table->id();

            $table->foreignId('tache_id')->constrained('taches')->cascadeOnDelete();
            $table->unsignedBigInteger('uploaded_by')->comment('FK → users.id');

            $table->string('nom_original', 255)->comment('Nom du fichier tel qu\'uploadé');
            $table->string('nom_stockage', 255)->comment('Nom physique sur le disque (UUID + extension)');
            $table->string('chemin', 500)->comment('Chemin relatif dans le storage');
            $table->string('mime_type', 100)->comment('Type MIME ex: application/pdf');
            $table->unsignedInteger('taille')->comment('Taille en octets');

            $table->timestamp('created_at')->useCurrent();
            $table->softDeletes();

            $table->index('tache_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tache_fichier');
    }
};
