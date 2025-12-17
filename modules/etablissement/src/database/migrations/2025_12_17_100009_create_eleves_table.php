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
        Schema::create('eleves', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique()->nullable(); // Code généré automatiquement
            $table->string('code_eleve')->unique()->nullable(); // Code lisible par l'utilisateur
            $table->unsignedBigInteger('etablissement_id')->nullable(); // FK vers etablissements (ou departments selon le contexte)
            $table->string('nom');
            $table->string('prenom');
            $table->date('date_naissance');
            $table->string('lieu_naissance')->nullable();
            $table->enum('sexe', ['M', 'F']);
            $table->enum('statut', ['preinscrit', 'actif', 'suspendu', 'radie', 'diplome'])->default('preinscrit');
            $table->string('email')->nullable();
            $table->string('telephone')->nullable();
            $table->text('adresse')->nullable();
            $table->date('date_inscription');
            $table->string('photo')->nullable(); // URL ou chemin vers la photo
            $table->string('nom_responsable')->nullable();
            $table->string('telephone_responsable')->nullable();
            $table->timestamps();
            $table->softDeletes();

            // Clé étrangère vers departments (utilisé comme établissement scolaire)
            // Note: Si une table etablissements existe, modifier cette migration pour pointer vers elle
            $table->foreign('etablissement_id')->references('id')->on('departments')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('eleves');
    }
};

