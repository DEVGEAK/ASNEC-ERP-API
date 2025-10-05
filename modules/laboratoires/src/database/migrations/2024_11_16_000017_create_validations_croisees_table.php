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
        Schema::create('validations_croisees', function (Blueprint $table) {
            $table->id();

            // Lien examen
            $table->unsignedBigInteger('examen_id');

            // Validation
            $table->string('nom_validation', 100);
            $table->text('expression_validation')->comment('Expression logique');

            // Message erreur
            $table->text('message_erreur');

            // Type
            $table->enum('type_validation', ['ERREUR', 'AVERTISSEMENT', 'INFO'])->default('ERREUR');

            // Comportement
            $table->boolean('bloquante')->default(true)->comment('Empêche validation si false');

            // Priorité
            $table->integer('ordre_execution')->default(1);

            // Gestion
            $table->boolean('actif')->default(true);

            // Audit
            $table->timestamps();

            // Foreign keys
            $table->foreign('examen_id')->references('id')->on('examens')->onDelete('cascade');

            // Indexes
            $table->index(['examen_id']);
            $table->index(['type_validation']);
            $table->index(['ordre_execution']);
            $table->index(['actif']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('validations_croisees');
    }
};
