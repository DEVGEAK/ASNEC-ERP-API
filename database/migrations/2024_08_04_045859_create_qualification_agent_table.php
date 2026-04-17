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
        Schema::create('qualification_agent', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger("qualification_id");
            $table->unsignedBigInteger("agent_id");

            $table->foreign("qualification_id")->references("id")->on("qualifications")->cascadeOnDelete();
            $table->foreign("agent_id")->references("id")->on("agents")->cascadeOnDelete();

            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('qualification_agent');
    }
};
