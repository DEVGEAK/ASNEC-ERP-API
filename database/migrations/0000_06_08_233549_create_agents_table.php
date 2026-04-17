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
        Schema::create('agents', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('personne_id');
            $table->string('matricule')->unique()->nullable();
            $table->string('email')->unique()->nullable();
            $table->string('telephone')->nullable();
            $table->string('adresse')->nullable();
            $table->string('fonction')->nullable();
            $table->date('date_embauche')->nullable();
            $table->date('date_fin_embauche')->nullable();
            $table->string('email_professionnel')->nullable();
            $table->enum('agents_status', ['Actif', 'En congé', 'Retraité'])->default('Actif');
            $table->enum('type_contrat', ['CDI', 'CDD', 'Stage', 'Apprentissage', 'Interim'])->nullable();
            $table->enum('horaire_travail', ['Temps plein', 'Temps partiel'])->nullable();

            $table->foreign('personne_id')->references('id')->on('personnes');

            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('agents');
    }
};
