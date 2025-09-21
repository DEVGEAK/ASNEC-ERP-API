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
        Schema::create('type_prelevement_methode', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_type_prelevement');
            $table->unsignedBigInteger('id_methode');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            // Clés étrangères
            $table->foreign('id_type_prelevement')
                ->references('id')->on('type_prelevements')
                ->onDelete('cascade');

            $table->foreign('id_methode')
                ->references('id_methode')->on('methode_analyses')
                ->onDelete('cascade');

            // Index composite pour éviter les doublons et améliorer les performances
            $table->unique(['id_type_prelevement', 'id_methode'], 'unique_type_methode');
            $table->index(['id_methode', 'is_active']);
            $table->index(['id_type_prelevement', 'is_active']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('type_prelevement_methode');
    }
};