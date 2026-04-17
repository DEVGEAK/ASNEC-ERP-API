<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (\Illuminate\Support\Facades\DB::connection()->getDatabaseName() === config('database.connections.master.database')) { return; }
        Schema::create('message_reponses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('message_id')->constrained('messages')->onDelete('cascade');
            $table->foreignId('expediteur_id')->constrained('users');
            $table->text('corps');
            $table->timestamps();
            $table->softDeletes();

            $table->index('message_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('message_reponses');
    }
};
