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
        Schema::create('devises', function (Blueprint $table) {
            $table->id();
            $table->string('code', 10)->unique()->comment('Code de la devise (XAF, USD, EUR, etc.)');
            $table->string('name', 100)->comment('Nom de la devise');
            $table->boolean('actif')->default(true)->comment('Statut de la devise');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('devises');
    }
};

