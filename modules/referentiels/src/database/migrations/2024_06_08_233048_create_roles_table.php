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
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string("code_role_sys")->unique();
            $table->string("code_role")->unique()->nullable();
            $table->string("name")->unique();
            $table->string("slug")->unique()->nullable();
            $table->string('description')->nullable();
            $table->boolean("status")->default(true);
            $table->boolean("status_system")->default(true);
            $table->unsignedBigInteger("created_by")->nullable();
            $table->unsignedBigInteger("updated_by")->nullable();
            $table->unsignedBigInteger("delete_by")->nullable();

            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('roles');
    }
};
