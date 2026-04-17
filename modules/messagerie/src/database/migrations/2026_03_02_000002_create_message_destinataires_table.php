<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (\Illuminate\Support\Facades\DB::connection()->getDatabaseName() === config('database.connections.master.database')) { return; }
        Schema::create('message_destinataires', function (Blueprint $table) {
            $table->id();
            $table->foreignId('message_id')->constrained('messages')->onDelete('cascade');
            $table->foreignId('user_id')->constrained('users');
            $table->enum('type', ['a', 'cc'])->default('a');
            $table->boolean('lu')->default(false);
            $table->timestamp('lu_at')->nullable();
            $table->boolean('favori')->default(false);
            $table->boolean('archive')->default(false);
            $table->timestamps();

            $table->unique(['message_id', 'user_id']);
            $table->index(['user_id', 'lu']);
            $table->index(['user_id', 'archive']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('message_destinataires');
    }
};
