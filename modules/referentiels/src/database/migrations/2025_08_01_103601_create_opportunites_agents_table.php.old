<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('opportunites_agents', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('opportunite_id');
            $table->unsignedBigInteger('agent_id');
            $table->date('date_assignation')->nullable();
            $table->boolean('actif')->default(true);
            $table->text('note')->nullable();
            $table->timestamps();
            
            $table->foreign('opportunite_id')->references('id')->on('opportunites')->onDelete('cascade');
            $table->foreign('agent_id')->references('id')->on('agents')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('opportunites_agents');
    }
};

