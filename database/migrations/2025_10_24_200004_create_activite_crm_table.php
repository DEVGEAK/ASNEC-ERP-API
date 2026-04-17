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
        Schema::create('activite_crm', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tiers_id')->nullable();
            $table->unsignedBigInteger('lead_id')->nullable();
            $table->unsignedBigInteger('opportunite_id')->nullable();
            $table->unsignedBigInteger('type_activites_tiers_id');
            $table->string('titre');
            $table->text('description')->nullable();
            $table->enum('statut', ['PLANIFIE', 'EN_COURS', 'TERMINE', 'ANNULE'])->default('PLANIFIE');
            $table->enum('priorite', ['BASSE', 'NORMALE', 'HAUTE', 'URGENTE'])->default('NORMALE');
            $table->dateTime('date_debut');
            $table->dateTime('date_fin')->nullable();
            $table->dateTime('date_realisation')->nullable();
            $table->dateTime('date_echeance')->nullable();
            $table->string('lieu')->nullable();
            $table->text('participants')->nullable(); // JSON des participants
            $table->text('resultats')->nullable();
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();

            // Clés étrangères
            $table->foreign('tiers_id')->references('id')->on('tiers')->onDelete('cascade');
            $table->foreign('lead_id')->references('id')->on('leads')->onDelete('cascade');
            $table->foreign('opportunite_id')->references('id')->on('opportunites')->onDelete('cascade');
            $table->foreign('type_activites_tiers_id')->references('id')->on('type_activites_tiers')->onDelete('cascade');
            $table->foreign('created_by')->references('id')->on('users')->onDelete('set null');
            $table->foreign('updated_by')->references('id')->on('users')->onDelete('set null');

            // Index pour optimiser les recherches
            $table->index('tiers_id');
            $table->index('lead_id');
            $table->index('opportunite_id');
            $table->index('type_activites_tiers_id');
            $table->index(['tiers_id', 'statut']);
            $table->index(['lead_id', 'statut']);
            $table->index(['opportunite_id', 'statut']);
            $table->index('statut');
            $table->index('priorite');
            $table->index('date_debut');
            $table->index('date_echeance');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('activite_crm');
    }
};
