<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (\Illuminate\Support\Facades\DB::connection()->getDatabaseName() === config('database.connections.master.database')) { return; }
        Schema::create('projets', function (Blueprint $table) {
            $table->id();

            // Relations cross-module
            $table->unsignedBigInteger('entreprise_id')->comment('FK → entreprises.id');
            $table->unsignedBigInteger('parent_id')->nullable()->comment('FK → projets.id (NULL si type=projet, obligatoire si type=feuille_route)');
            $table->unsignedBigInteger('tiers_id')->nullable()->comment('FK → tiers.id (client rattaché)');
            $table->unsignedBigInteger('facture_id')->nullable()->comment('FK → factures.id (devis/contrat lié)');
            $table->unsignedBigInteger('created_by')->comment('FK → users.id');
            $table->unsignedBigInteger('chef_projet_id')->nullable()->comment('FK → users.id');

            // Type et structure
            $table->enum('type', ['projet', 'feuille_route'])->default('projet')->comment('projet = racine, feuille_route = rattachée à un projet parent');
            $table->string('code', 50)->comment('Code unique ex: PROJ-2026-001');
            $table->string('nom', 255)->comment('Nom du projet ou de la feuille de route');
            $table->text('description')->nullable();

            // Statut et priorité
            $table->enum('statut', ['brouillon', 'actif', 'en_pause', 'termine', 'annule'])->default('brouillon');
            $table->enum('priorite', ['basse', 'normale', 'haute', 'urgente'])->nullable()->default('normale')->comment('Applicable pour type=projet');
            $table->enum('visibilite', ['prive', 'equipe', 'public'])->default('equipe');

            // Planification
            $table->date('date_debut_prevue')->nullable();
            $table->date('date_fin_prevue')->nullable();
            $table->date('date_debut_reelle')->nullable();
            $table->date('date_fin_reelle')->nullable();

            // Budget et avancement
            $table->decimal('budget_estime', 15, 2)->nullable()->comment('Applicable pour type=projet');
            $table->decimal('budget_consomme', 15, 2)->default(0)->comment('Calculé depuis les saisies de temps');
            $table->tinyInteger('avancement')->unsigned()->default(0)->comment('Pourcentage 0-100');

            // Affichage
            $table->string('couleur', 7)->nullable()->comment('Couleur hex ex: #3B82F6');
            $table->boolean('est_publique')->default(false)->comment('Visible par les membres client (utile pour feuille_route)');

            $table->timestamp('archived_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            // Index
            $table->index('entreprise_id');
            $table->index('parent_id');
            $table->index('type');
            $table->index('statut');
            $table->unique(['entreprise_id', 'code'], 'projets_entreprise_code_unique');
        });

        // FK intra-module : self-reference
        Schema::table('projets', function (Blueprint $table) {
            $table->foreign('parent_id')->references('id')->on('projets')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('projets');
    }
};
