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
        Schema::create('version_plan_comptable_pays', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('version_plan_comptable_id');
            $table->unsignedBigInteger('pays_id');
            $table->timestamps();

            $table->foreign('version_plan_comptable_id')
                ->references('id')
                ->on('version_plan_comptable')
                ->onDelete('cascade');
            
            $table->foreign('pays_id')
                ->references('id')
                ->on('pays')
                ->onDelete('cascade');

            $table->unique(['version_plan_comptable_id', 'pays_id'], 'version_plan_comptable_pays_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('version_plan_comptable_pays');
    }
};

