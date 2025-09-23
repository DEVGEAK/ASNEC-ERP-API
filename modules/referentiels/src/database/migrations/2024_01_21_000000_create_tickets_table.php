<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->string('numero_ticket', 20)->unique(); // Format: TKT-YYYY-XXXXXX
            $table->string('titre');
            $table->text('description');

            // Classification
            $table->unsignedBigInteger('type_ticket_id');
            $table->enum('priorite', ['critique', 'haute', 'moyenne', 'basse'])->default('moyenne');
            $table->enum('urgence', ['critique', 'haute', 'moyenne', 'basse'])->default('moyenne');
            $table->enum('impact', ['critique', 'haute', 'moyenne', 'basse'])->default('moyenne');

            // Statut et workflow
            $table->enum('statut', [
                'nouveau', 'ouvert', 'en_cours', 'en_attente',
                'resolu', 'ferme', 'annule'
            ])->default('nouveau');

            // Personnes impliquées
            $table->unsignedBigInteger('tiers_id');
            $table->unsignedBigInteger('department_id');

            // Dates importantes
            $table->timestamp('date_emission')->nullable();
            $table->timestamp('date_ouverture')->nullable();
            $table->timestamp('date_prise_charge')->nullable();
            $table->timestamp('date_resolution')->nullable();
            $table->timestamp('date_fermeture')->nullable();

            // Métadonnées de traçabilité
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->unsignedBigInteger('assigned_to')->nullable(); // Assigné à
            $table->unsignedBigInteger('resolved_by')->nullable(); // Résolu par
            $table->unsignedBigInteger('closed_by')->nullable(); // Fermé par

            $table->timestamps();
            $table->softDeletes();

            // Index pour les performances
            $table->index(['statut']);
            $table->index(['priorite']);
            $table->index(['type_ticket_id']);
            $table->index(['tiers_id']);
            $table->index(['department_id']);
            $table->index(['assigned_to']);
            $table->index(['created_by']);
            $table->index(['date_emission']);
            $table->index(['date_resolution']);

            // Contraintes de clés étrangères
            $table->foreign('type_ticket_id')->references('id')->on('type_tickets');
        });
    }

    public function down()
    {
        Schema::dropIfExists('tickets');
    }
};