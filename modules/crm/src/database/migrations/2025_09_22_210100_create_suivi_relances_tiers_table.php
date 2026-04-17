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
        Schema::create('suivi_relances_tiers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tiers_id');
            $table->unsignedBigInteger('objet_relance_id');
            $table->enum('priorite', ['BASSE', 'NORMALE', 'HAUTE', 'URGENTE'])->default('NORMALE');
            $table->enum('statut', ['PLANIFIE', 'REALISE', 'REPORTE', 'ANNULE'])->default('PLANIFIE');
            $table->datetime('date_prevue');
            $table->datetime('date_realisee')->nullable();
            $table->datetime('prochaine_relance')->nullable();
            $table->enum('canal_communication', ['TEL', 'EMAIL', 'SMS', 'COURRIER', 'VISITE']);
            $table->text('contenu_echange')->nullable();
            $table->text('resultat_obtenu')->nullable();
            $table->text('actions_suivre')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();

            // Clés étrangères
            $table->foreign('tiers_id')->references('id')->on('tiers')->onDelete('cascade');
            $table->foreign('objet_relance_id')->references('id')->on('objet_relances')->onDelete('cascade');
            $table->foreign('created_by')->references('id')->on('users')->onDelete('set null');
            $table->foreign('updated_by')->references('id')->on('users')->onDelete('set null');

            // Index pour optimiser les recherches
            $table->index('tiers_id');
            $table->index(['tiers_id', 'statut']);
            $table->index(['tiers_id', 'date_prevue']);
            $table->index('priorite');
            $table->index('statut');
            $table->index('date_prevue');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('suivi_relances_tiers');
    }
};

