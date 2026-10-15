<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (\Illuminate\Support\Facades\DB::connection()->getDatabaseName() === config('database.connections.master.database')) { return; }

        if (Schema::hasTable('ticket_categories')) { return; }

        Schema::create('ticket_categories', function (Blueprint $table) {
            $table->id();
            $table->string('nom', 100);
            $table->string('couleur', 30)->default('amber');
            $table->string('icone', 100)->nullable();
            $table->unsignedTinyInteger('ordre')->default(0);
            $table->boolean('actif')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ticket_categories');
    }
};
