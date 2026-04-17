<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (\Illuminate\Support\Facades\DB::connection()->getDatabaseName() === config('database.connections.master.database')) { return; }
        Schema::create('erp_configurations', function (Blueprint $table) {
            $table->id();
            $table->string('nom', 150);
            $table->string('module', 100);
            $table->string('tag', 100)->unique();
            $table->unsignedTinyInteger('valeur')->default(7)->comment('Heure d\'envoi (0-23)');
            $table->unsignedTinyInteger('jour_rappel')->default(1)->comment('Nombre de jours avant l\'événement');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('erp_configurations');
    }
};
