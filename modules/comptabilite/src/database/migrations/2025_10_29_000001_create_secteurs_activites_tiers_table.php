<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (\Illuminate\Support\Facades\DB::connection()->getDatabaseName() === config('database.connections.master.database')) { return; }
        Schema::create('secteurs_activites_tiers', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique()->comment('Code du secteur d\'activité');
            $table->string('libelle', 100)->comment('Libellé du secteur d\'activité');
            $table->text('description')->nullable()->comment('Description détaillée du secteur');
            $table->boolean('actif')->default(true)->comment('Secteur actif ou non');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('secteurs_activites_tiers');
    }
};
