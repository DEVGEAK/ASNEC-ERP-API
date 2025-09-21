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
        Schema::create('type_prelevement_contenant', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_type_prelevement');
            $table->unsignedBigInteger('id_contenant');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            // Clés étrangères
            $table->foreign('id_type_prelevement')
                ->references('id')->on('type_prelevements')
                ->onDelete('cascade');

            $table->foreign('id_contenant')
                ->references('id_contenant')->on('contenants')
                ->onDelete('cascade');

            // Index composite pour éviter les doublons et améliorer les performances
            $table->unique(['id_type_prelevement', 'id_contenant'], 'unique_type_contenant');
            $table->index(['id_contenant', 'is_active']);
            $table->index(['id_type_prelevement', 'is_active']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('type_prelevement_contenant');
    }
};