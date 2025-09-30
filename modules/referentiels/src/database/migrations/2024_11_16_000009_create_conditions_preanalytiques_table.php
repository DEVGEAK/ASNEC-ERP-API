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
        Schema::create('conditions_preanalytiques', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('examen_id');
            $table->enum('type_condition', ['JEJUNE', 'HEURE_PRELEVEMENT', 'MEDICAMENT', 'ACTIVITE_PHYSIQUE', 'HYDRATATION', 'AUTRE']);
            $table->text('description');
            $table->boolean('obligatoire')->default(false);
            $table->text('message_patient')->nullable();
            $table->timestamps();

            // Foreign keys
            $table->foreign('examen_id')->references('id')->on('examens')->onDelete('cascade');

            // Indexes
            $table->index(['examen_id']);
            $table->index(['type_condition']);
            $table->index(['obligatoire']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('conditions_preanalytiques');
    }
};