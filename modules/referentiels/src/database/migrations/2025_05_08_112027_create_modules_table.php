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
        Schema::create('modules', function (Blueprint $table) {
            $table->id();
            $table->string("code_module_sys")->unique();
            $table->string("code_module")->unique()->nullable();
            $table->string("libelle")->unique();
            $table->string("slug")->unique();
            $table->string("description")->nullable();
            $table->boolean("actif")->default(false);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('modules');
    }
};
