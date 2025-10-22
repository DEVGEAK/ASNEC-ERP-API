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
            $table->string('nom');
            $table->string('prenom');
            $table->string('entreprise')->nullable();
            $table->string('email')->unique();
            $table->string('telephone')->nullable();
            $table->string('fonction')->nullable();
            
            // Relations
            $table->foreignId('source_leads_id')->nullable()->constrained('source_leads')->onDelete('set null');
            $table->foreignId('secteur_activite_id')->nullable()->constrained('secteur_activites_tiers')->onDelete('set null');
            
            // Informations du lead
            $table->string('taille')->nullable(); // Taille de l'entreprise (TPE, PME, ETI, GE)
            $table->string('interet')->nullable(); // Niveau d'intérêt (Faible, Moyen, Élevé)
            $table->enum('etat_lead', ['Nouveau', 'Contacté', 'Qualifié', 'Non intéressé'])->default('Nouveau');
            $table->integer('score')->default(0); // Score du lead (0-100)
            $table->text('note_interne')->nullable();
            $table->timestamp('date_derniere_interaction')->nullable();
            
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

