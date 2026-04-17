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
        Schema::create('villes', function (Blueprint $table) {
            $table->id();
            $table->string("code_ville_sys")->unique();
            $table->string("code_ville")->unique()->nullable();
            $table->string("name");
            $table->string("slug")->nullable();
            $table->string('description')->nullable();
            $table->unsignedBigInteger('pays_id');
            $table->boolean("status")->default(true);
            $table->unsignedBigInteger("created_by")->nullable();
            $table->unsignedBigInteger("updated_by")->nullable();
            $table->unsignedBigInteger("delete_by")->nullable();

            $table->timestamps();
            $table->softDeletes();

            // Foreign key
            $table->foreign('pays_id')->references('id')->on('pays')->onDelete('cascade');
            $table->index('pays_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('villes');
    }
};

