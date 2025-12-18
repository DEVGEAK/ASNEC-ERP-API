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
        Schema::create('bulletins', function (Blueprint $table) {
            $table->id();
            $table->string('numero_bulletin', 50)->unique();

            // Relations
            $table->unsignedBigInteger('eleve_id');
            $table->unsignedBigInteger('periode_id');
            $table->unsignedBigInteger('classe_id');
            $table->unsignedBigInteger('annee_scolaire_id');
            $table->unsignedBigInteger('department_id')->nullable();

            // Snapshot des informations élève (figées au moment de l'émission)
            $table->string('eleve_nom');
            $table->string('eleve_prenom');
            $table->string('eleve_code')->nullable();
            $table->date('eleve_date_naissance')->nullable();
            $table->string('eleve_lieu_naissance')->nullable();

            // Résultats (figés)
            $table->decimal('moyenne_generale', 5, 2);
            $table->decimal('total_points', 10, 2);
            $table->decimal('total_coefficients', 10, 2);
            $table->integer('rang');
            $table->integer('effectif_classe');

            // Administratif
            $table->text('appreciation')->nullable();
            $table->string('decision_conseil', 100)->nullable(); // "Passe en classe supérieure", etc.
            $table->date('date_emission');
            $table->date('date_validation')->nullable();
            $table->unsignedBigInteger('valide_par')->nullable(); // user_id
            $table->enum('status', ['brouillon', 'valide', 'distribue'])->default('brouillon');

            // Sécurité et traçabilité
            $table->string('hash_verification', 64)->unique(); // Pour QR code

            $table->timestamps();
            $table->softDeletes();

            // Clés étrangères
            $table->foreign('eleve_id')->references('id')->on('eleves')->onDelete('cascade');
            $table->foreign('periode_id')->references('id')->on('periodes')->onDelete('cascade');
            $table->foreign('classe_id')->references('id')->on('classes')->onDelete('cascade');
            $table->foreign('annee_scolaire_id')->references('id')->on('annees_scolaires')->onDelete('cascade');
            $table->foreign('department_id')->references('id')->on('departments')->onDelete('set null');

            // Index
            $table->index(['eleve_id', 'periode_id']);
            $table->index(['classe_id', 'periode_id']);
            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bulletins');
    }
};
