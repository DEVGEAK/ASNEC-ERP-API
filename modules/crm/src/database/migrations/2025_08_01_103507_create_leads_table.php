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
        Schema::create('leads', function (Blueprint $table) {
            $table->id();
            $table->string('code_lead_sys')->unique()->nullable();
            $table->string('nom_complet')->nullable();
            $table->string('entreprise')->nullable();
            $table->string('email')->unique();
            $table->string('telephone')->nullable();
            $table->string('fonction')->nullable();
            
            // Relations
            $table->foreignId('source_leads_id')->nullable()->constrained('source_leads')->onDelete('set null');
            $table->foreignId('secteur_activite_id')->nullable()->constrained('secteur_activites_tiers')->onDelete('set null');
            
            // Informations du lead
            $table->enum('type', ['Particulier', 'Entreprise', 'Organisation'])->default('Particulier');
            $table->string('taille')->nullable(); // Taille de l'entreprise (1-5, 6-10, 11-20, 20-50, 51-100, 101 +)
            $table->enum('interet', ['FAIBLE', 'MOYEN', 'ELEVE'])->default('FAIBLE');
            $table->enum('etat_lead', ['NOUVEAU', 'QUALIFIE', 'PROPOSITION', 'GAGNE','PERDU','STANDBY'])->default('NOUVEAU');
            $table->integer('score')->default(0); // Score du lead (0-100)
            $table->decimal('budget_estimatif', 15, 2)->nullable(); // Budget estimatif
            $table->decimal('budget_valide', 15, 2)->nullable(); // Budget valide
            $table->text('note_interne')->nullable();
            $table->timestamp('date_derniere_interaction')->nullable();
            //date qualifié
            $table->timestamp('date_qualifie')->nullable();
            //date proposition
            $table->timestamp('date_proposition')->nullable();
            //date gagné
            $table->timestamp('date_gagne')->nullable();
            //date perdu
            $table->timestamp('date_perdu')->nullable();
            //date standby
            $table->timestamp('date_standby')->nullable();

            // Ajouter raison_perte_id
            $table->foreignId('raison_perte_id')->nullable()->after('etat_lead')->constrained('raison_perte')->onDelete('set null');
            
            // Ajouter les champs de statistiques
            $table->unsignedInteger('nombre_relance_planifie')->default(0)->after('date_derniere_interaction');
            $table->unsignedInteger('nombre_relance_realise')->default(0)->after('nombre_relance_planifie');
            $table->unsignedInteger('nombre_activite_planifie')->default(0)->after('nombre_relance_realise');
            $table->unsignedInteger('nombre_activite_realise')->default(0)->after('nombre_activite_planifie');
            $table->unsignedInteger('nombre_proposition_effectuee')->default(0)->after('nombre_activite_realise');
            

            // Audit
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->unsignedBigInteger('delete_by')->nullable();
            
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('leads');
    }
};

