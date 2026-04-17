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
        Schema::create('step_modules', function (Blueprint $table) {
            $table->id();
            $table->integer("step");
            $table->string("libelle");
            $table->boolean("actif")->default(true);
            $table->unsignedBigInteger("module_id")->nullable();

            $table->foreign('module_id')->references('id')
                ->on('modules');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('step_modules');
    }
};
