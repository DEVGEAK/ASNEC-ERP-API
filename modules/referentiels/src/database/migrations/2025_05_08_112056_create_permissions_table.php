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
        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string("code_permission_sys")->unique();
            $table->string("code_permission")->unique()->nullable();
            $table->string('name')->nullable();
            $table->string("slug")->unique();
            $table->boolean("status")->default(true);
            $table->unsignedBigInteger("parent")->nullable();
            $table->unsignedBigInteger("module_id")->nullable();
            $table->enum("type", ["administration", "user_current", "system"])->default("user_current");
            $table->foreign("parent")->references("id")->on("permissions")->cascadeOnDelete();
            $table->foreign("module_id")->references("id")->on("modules")->cascadeOnDelete();
            $table->unsignedBigInteger("created_by")->nullable();
            $table->unsignedBigInteger("updated_by")->nullable();

            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('permissions');
    }
};
