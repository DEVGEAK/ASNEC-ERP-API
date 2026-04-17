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
        if (!Schema::hasTable('historique_factures')) {
            Schema::create('historique_factures', function (Blueprint $table) {
                $table->id();
                
                // Référence à la facture
                $table->foreignId('facture_id')->constrained('factures')->onDelete('cascade');
                
                // Type d'action effectuée
                $table->string('action', 50)->comment('Type d\'action: created, updated, deleted, validation_interne, validation_externe, annulation, archivage, devis_envoye, facture_envoyee, converted_to_facture, created_from_devis');
                
                // Description de l'action (lisible par l'utilisateur)
                $table->text('description')->nullable();
                
                // Utilisateur ayant effectué l'action
                $table->unsignedBigInteger('user_id')->nullable()->comment('ID de l\'utilisateur ayant effectué l\'action');
                $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
                
                // Données supplémentaires (JSON) pour stocker des informations contextuelles
                // Exemples:
                // - Pour "validation_externe": { "etat": "valide_par_client", "validation_externe_par": 123 }
                // - Pour "converted_to_facture": { "facture_id": 456, "devis_id": 789 }
                // - Pour "envoye": { "email": "client@example.com", "envoye_par": 123 }
                // - Pour "annulation": { "raison": "Erreur de saisie" }
                // - Pour "updated": { "champs_modifies": ["montant_reduction"], "anciennes_valeurs": {...}, "nouvelles_valeurs": {...} }
                $table->json('donnees')->nullable()->comment('Données supplémentaires au format JSON');
                
                // Métadonnées pour audit et sécurité
                $table->string('ip_address', 45)->nullable()->comment('Adresse IP de l\'utilisateur');
                $table->text('user_agent')->nullable()->comment('User agent du navigateur');
                
                // Timestamp de l'action
                $table->timestamp('created_at')->useCurrent();
                
                // Index pour optimiser les requêtes
                $table->index('facture_id');
                $table->index('action');
                $table->index('user_id');
                $table->index('created_at');
                $table->index(['facture_id', 'created_at']); // Pour récupérer l'historique chronologique
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('historique_factures');
    }
};
