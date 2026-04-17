<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (\Illuminate\Support\Facades\DB::connection()->getDatabaseName() === config('database.connections.master.database')) { return; }
        Schema::create('projet_fichiers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('projet_id')->constrained('projets')->cascadeOnDelete();
            $table->unsignedBigInteger('uploaded_by')->comment('FK → users.id');
            $table->string('nom_original', 255);
            $table->string('nom_stockage', 255);
            $table->string('chemin', 500);
            $table->string('mime_type', 100);
            $table->unsignedInteger('taille')->comment('Taille en octets');
            $table->timestamp('created_at')->useCurrent();
            $table->softDeletes();
            $table->index('projet_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('projet_fichiers');
    }
};
