<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (\Illuminate\Support\Facades\DB::connection()->getDatabaseName() === config('database.connections.master.database')) { return; }
        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->string('sujet', 255);
            $table->text('corps');
            $table->enum('priorite', ['haute', 'normale', 'faible'])->default('normale');
            $table->foreignId('expediteur_id')->constrained('users');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('messages');
    }
};
