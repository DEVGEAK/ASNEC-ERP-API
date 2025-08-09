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
        Schema::create('ligne_compte_banc', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('compte_bancaire_id');
            $table->unsignedBigInteger('ligne_budgetaire_id');

            $table->foreign('compte_bancaire_id')
                ->references('id')
                ->on('compte_bancaires')
                ->onDelete('cascade');

            $table->foreign('ligne_budgetaire_id')
                ->references('id')
                ->on('ligne_budgetaires')
                ->onDelete('cascade');

            $table->unique(['compte_bancaire_id', 'ligne_budgetaire_id']);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ligne_budgetaire_compte_bancaire');
    }
};
