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
        Schema::create('step_module_departments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger("step_module_id")->nullable();
            $table->unsignedBigInteger("department_id")->nullable();

            $table->foreign('step_module_id')->references('id')
                ->on('step_modules');
            $table->foreign('department_id')->references('id')
                ->on('departments');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('step_module_departments');
    }
};
