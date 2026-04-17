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
        Schema::create('evenements_agenda', function (Blueprint $table) {
            $table->id();
            
            // Informations de base
            $table->string('titre');
            $table->text('description')->nullable();
            
            // Dates
            $table->dateTime('date_debut');
            $table->dateTime('date_fin')->nullable();
            $table->boolean('toute_journee')->default(false);
            
            // Source polymorphique (activité, relance, etc.)
            $table->string('source_type')->nullable(); // 'Asnec\Crm\App\Models\ActiviteCrm', etc.
            $table->unsignedBigInteger('source_id')->nullable();
            $table->string('module_source'); // 'crm', 'rh', 'projet', etc.
            
            // Classification
            $table->string('type'); // 'activite', 'relance', 'reunion', 'rdv', 'conge', etc.
            $table->enum('statut', ['planifie', 'en_cours', 'termine', 'annule', 'reporte'])->default('planifie');
            $table->enum('priorite', ['basse', 'normale', 'haute', 'urgente'])->default('normale');
            
            // Assignation
            $table->unsignedBigInteger('user_id'); // Créateur
            $table->json('participants')->nullable(); // Liste des participants
            
            // Lien avec entités (optionnel, selon le contexte)
            $table->unsignedBigInteger('lead_id')->nullable();
            $table->unsignedBigInteger('opportunite_id')->nullable();
            $table->unsignedBigInteger('tiers_id')->nullable();
            
            // Personnalisation affichage
            $table->string('couleur', 7)->nullable(); // #FF5733
            $table->string('icone')->nullable();
            
            // Récurrence (pour futur)
            $table->boolean('est_recurrent')->default(false);
            $table->json('regles_recurrence')->nullable();
            
            // Localisation
            $table->string('lieu')->nullable();
            $table->string('lien_visio')->nullable();
            
            $table->timestamps();
            $table->softDeletes();
            
            // Index pour performance
            $table->index(['source_type', 'source_id']);
            $table->index(['date_debut', 'date_fin']);
            $table->index(['user_id', 'statut']);
            $table->index('module_source');
            $table->index('type');
            $table->index(['lead_id', 'opportunite_id', 'tiers_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('evenements_agenda');
    }
};

