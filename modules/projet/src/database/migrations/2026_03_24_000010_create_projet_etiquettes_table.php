<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (\Illuminate\Support\Facades\DB::connection()->getDatabaseName() === config('database.connections.master.database')) { return; }
        Schema::create('projet_etiquettes', function (Blueprint $table) {
            $table->id();

            $table->foreignId('projet_id')->constrained('projets')->cascadeOnDelete()->comment('type=projet uniquement');

            $table->string('nom', 100)->comment('Ex: bug, design, urgent');
            $table->string('couleur', 7)->default('#6B7280')->comment('Couleur hex d\'affichage');

            $table->timestamps();

            $table->unique(['projet_id', 'nom'], 'projet_etiquettes_nom_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('projet_etiquettes');
    }
};
