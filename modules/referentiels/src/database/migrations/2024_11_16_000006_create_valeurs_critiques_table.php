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
        Schema::create('valeurs_critiques', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('parametre_analyse_id');
            $table->decimal('valeur_critique_min', 10, 2)->nullable();
            $table->decimal('valeur_critique_max', 10, 2)->nullable();
            $table->enum('niveau_alerte', ['Attention', 'Alerte', 'Critique']);
            $table->text('action_requise')->nullable();
            $table->integer('delai_notification_minutes')->nullable();
            $table->timestamps();

            // Foreign keys
            $table->foreign('parametre_analyse_id')->references('id')->on('parametres_analyse')->onDelete('cascade');

            // Indexes
            $table->index(['parametre_analyse_id']);
            $table->index(['niveau_alerte']);

            // Note: Check constraint for valeur_critique_min < valeur_critique_max should be handled at application level
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('valeurs_critiques');
    }
};