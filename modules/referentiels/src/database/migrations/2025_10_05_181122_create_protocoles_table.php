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
        Schema::create('protocoles', function (Blueprint $table) {
            $table->id();
            $table->string('nom', 200);
            $table->unsignedBigInteger('source_id');
            $table->unsignedBigInteger('pathologie_id');
            $table->unsignedBigInteger('version_protocole_id');
            $table->boolean('actif')->default(true);
            $table->timestamps();

            $table->foreign('source_id')->references('id')->on('sources_protocole')->onDelete('cascade');
            $table->foreign('pathologie_id')->references('id')->on('pathologies')->onDelete('cascade');
            $table->foreign('version_protocole_id')->references('id')->on('version_protocoles')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('protocoles');
    }
};
