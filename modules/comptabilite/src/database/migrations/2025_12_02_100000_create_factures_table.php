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
        if (!Schema::hasTable('factures')) {
            Schema::create('factures', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('reception_id')->nullable();
            $table->unsignedBigInteger('patient_id')->nullable();
            // Champs CRM
            $table->unsignedBigInteger('opportunite_id')->nullable();
            $table->unsignedBigInteger('tiers_id')->nullable();
            $table->unsignedBigInteger('lead_id')->nullable();
            $table->unsignedBigInteger('commande_id')->nullable()->comment('Commande associée');
            $table->date('date_proposition')->nullable();
            $table->date('date_facture')->nullable();
            $table->date('date_echeance')->nullable();
            $table->enum('tag', ['client', 'fournisseur'])->nullable()->index('tag');
            $table->integer('duree_validite')->nullable()->comment('Durée de validité en jours');
            
            // Contrainte conditionnelle : seulement si la table modes_reglement existe
            if (Schema::hasTable('modes_reglement')) {
            $table->foreignId('mode_reglement_id')->nullable()->constrained('modes_reglement')->nullOnDelete();
            } else {
                $table->unsignedBigInteger('mode_reglement_id')->nullable()->comment('Mode de règlement (table modes_reglement non disponible)');
            }
            
            $table->unsignedBigInteger('condition_reglement_id')->nullable()->comment('Condition de règlement associée');
            $table->unsignedBigInteger('moyen_paiement_id')->nullable()->comment('Moyen de paiement associé');
            $table->date('date_expedition')->nullable();
            $table->date('date_livraison')->nullable();
            $table->text('note_public')->nullable();
            $table->text('note_privee')->nullable();
            $table->string('titre')->nullable();
            $table->string('code')->nullable()->unique();
            $table->string('numero_facture')->nullable()->unique();
            $table->string('numero_devis')->nullable()->unique();
            $table->double("montant_total")->nullable();
            $table->double("montant_ht")->nullable();
            $table->double("montant_tva")->nullable();
            $table->double("montant_ttc")->nullable();
            $table->double("montant_a_payer")->nullable();
            $table->double("montant_paye")->nullable();
            $table->double("montant_reduction")->nullable();
            $table->double("montant_restant")->nullable();
            $table->double("part_assureur")->nullable();
            $table->double("part_client")->nullable();
            $table->double("taux_assurance")->nullable();
            $table->unsignedBigInteger("created_by")->nullable();
            $table->unsignedBigInteger("updated_by")->nullable();
            
            $table->enum("type", ["proforma", "facture", "avoir"])->default("proforma");
            $table->enum("taux_applicable", ["taux global", "taux partiel", "standard"])->default("standard");
            
            // ============================================
            // CHAMPS AVOIRS
            // ============================================
            
            // Type d'avoir (si type = 'avoir')
            $table->enum('type_avoir', ['avoir_total', 'avoir_partiel', 'note_credit'])
                  ->nullable()
                  ->comment('Type avoir si applicable');
            
            // Lien avec facture d'origine
            $table->unsignedBigInteger('facture_origine_id')
                  ->nullable()
                  ->comment('Facture d\'origine pour avoir total/partiel');
            
            // Motif de l'avoir
            $table->enum('motif_avoir', [
                'retour_marchandise',
                'erreur_facturation',
                'geste_commercial',
                'annulation',
                'rabais_posterieur',
                'autre'
            ])
                  ->nullable()
                  ->comment('Motif de création de l\'avoir');
            
            $table->text('description_motif')
                  ->nullable()
                  ->comment('Description détaillée du motif');
            
            // Gestion remboursement/imputation
            $table->enum('statut_avoir', [
                'non_traite',
                'partiellement_impute',
                'impute',
                'rembourse'
            ])
                  ->nullable()
                  ->default('non_traite')
                  ->comment('Statut traitement avoir');
            
            $table->decimal('montant_rembourse', 20, 2)
                  ->default(0.00)
                  ->comment('Montant remboursé');
            
            $table->decimal('montant_impute_avoir', 20, 2)
                  ->default(0.00)
                  ->comment('Montant imputé sur d\'autres factures');
            
            $table->dateTime('date_remboursement')
                  ->nullable()
                  ->comment('Date de remboursement');
            
            $table->unsignedBigInteger('rembourse_par')
                  ->nullable()
                  ->comment('Utilisateur ayant effectué le remboursement');
            
            // ============================================
            // NOUVEAUX CHAMPS DE STATUT SÉPARÉS
            // ============================================
            
            // Validation interne (commun aux devis et factures)
            $table->enum('etat_validation_interne', [
                'brouillon',
                'valide_par_hierarchie',
                'annule',
                'archive'
            ])->default('brouillon')
              ->comment('État de validation interne par l\'entreprise');
            
            // Statuts spécifiques aux devis (type = 'proforma')
            $table->enum('statut_envoie_devis', [
                'en_attente',
                'envoye'
            ])->nullable()->default(null)
              ->comment('Statut d\'envoi du devis (null si type = facture)');
            
            $table->enum('etat_validation_externe', [
                'en_attente',
                'valide_par_client',
                'refuse'
            ])->nullable()->default(null)
              ->comment('État de validation externe par le client (null si type = facture)');
            
            // Statuts spécifiques aux factures (type = 'facture')
            $table->enum('statut_envoie_facture', [
                'en_attente',
                'envoye'
            ])->nullable()->default(null)
              ->comment('Statut d\'envoi de la facture (null si type = proforma)');
            
            $table->enum('etat_paiement', [
                'non_paye',
                'partiel',
                'paye',
                'rembourse'
            ])->nullable()->default(null)
              ->comment('État de paiement (null si type = proforma)');
            
            // ============================================
            // DATES DE TRACABILITÉ
            // ============================================
            
            // Dates validation interne
            $table->dateTime('date_validation_interne')->nullable()
                  ->comment('Date de validation par la hiérarchie');
            $table->dateTime('date_annulation')->nullable()
                  ->comment('Date d\'annulation');
            $table->dateTime('date_archivage')->nullable()
                  ->comment('Date d\'archivage (état final)');
            
            // Dates devis
            $table->dateTime('date_envoi_devis')->nullable()
                  ->comment('Date d\'envoi du devis au client');
            $table->dateTime('date_validation_externe')->nullable()
                  ->comment('Date de validation/refus par le client');
            
            // Dates factures
            $table->date('date_emission_facture')->nullable()
                  ->comment('Date d\'émission de la facture');
            $table->dateTime('date_envoi_facture')->nullable()
                  ->comment('Date d\'envoi de la facture au client');
            $table->dateTime('date_premier_paiement')->nullable()
                  ->comment('Date du premier paiement reçu (calculé automatiquement)');
            $table->dateTime('date_paiement_complet')->nullable()
                  ->comment('Date de paiement complet (calculé automatiquement, = date_premier_paiement si paiement unique)');
            
            // ============================================
            // UTILISATEURS RESPONSABLES DES ACTIONS
            // ============================================
            
            // Validation interne
            $table->unsignedBigInteger('validated_by')->nullable()
                  ->comment('Utilisateur qui a validé par la hiérarchie');
            $table->unsignedBigInteger('annule_par')->nullable()
                  ->comment('Utilisateur qui a annulé');
            $table->unsignedBigInteger('archive_par')->nullable()
                  ->comment('Utilisateur qui a archivé');
            
            // Devis
            $table->unsignedBigInteger('envoye_devis_par')->nullable()
                  ->comment('Utilisateur qui a envoyé le devis');
            $table->unsignedBigInteger('validation_externe_par')->nullable()
                  ->comment('Utilisateur qui a validé/refusé (peut être le client ou un utilisateur système)');
            
            // Factures
            $table->unsignedBigInteger('envoye_facture_par')->nullable()
                  ->comment('Utilisateur qui a envoyé la facture');

            $table->foreign('reception_id')->references('id')->on('receptions')->cascadeOnDelete();
            $table->foreign('patient_id')->references('id')->on('patients')->cascadeOnDelete();
            
            // Clés étrangères CRM (les tables CRM doivent être créées avant cette migration)
            $table->foreign('opportunite_id')->references('id')->on('opportunites')->nullOnDelete();
            $table->foreign('tiers_id')->references('id')->on('tiers')->nullOnDelete();
            $table->foreign('lead_id')->references('id')->on('leads')->nullOnDelete();
            
            // Clé étrangère pour commande (si la table existe)
            if (Schema::hasTable('commandes')) {
                $table->foreign('commande_id')->references('id')->on('commandes')->nullOnDelete();
            }
            
            // Clés étrangères pour les utilisateurs responsables
            $table->foreign('validated_by')->references('id')->on('users')->nullOnDelete();
            $table->foreign('annule_par')->references('id')->on('users')->nullOnDelete();
            $table->foreign('archive_par')->references('id')->on('users')->nullOnDelete();
            $table->foreign('envoye_devis_par')->references('id')->on('users')->nullOnDelete();
            $table->foreign('validation_externe_par')->references('id')->on('users')->nullOnDelete();
            $table->foreign('envoye_facture_par')->references('id')->on('users')->nullOnDelete();
            
            // Clés étrangères pour condition de règlement et moyen de paiement
            // (ajoutées conditionnellement si les tables existent)
            if (Schema::hasTable('conditions_reglement')) {
                $table->foreign('condition_reglement_id')->references('id')->on('conditions_reglement')->nullOnDelete();
            }
            if (Schema::hasTable('moyen_paiement')) {
                $table->foreign('moyen_paiement_id')->references('id')->on('moyen_paiement')->nullOnDelete();
            }
            
            // Clés étrangères pour avoirs
            $table->foreign('facture_origine_id')
                  ->references('id')
                  ->on('factures')
                  ->onDelete('set null');
            
            $table->foreign('rembourse_par')
                  ->references('id')
                  ->on('users')
                  ->onDelete('set null');
            
            // Index pour améliorer les performances
            $table->index('opportunite_id');
            $table->index('tiers_id');
            $table->index('lead_id');
            $table->index('commande_id');
            $table->index('type');
            $table->index('date_facture');
            $table->index('etat_validation_interne');
            $table->index('statut_envoie_devis');
            $table->index('etat_validation_externe');
            $table->index('statut_envoie_facture');
            $table->index('etat_paiement');
            $table->index('validated_by');
            $table->index('annule_par');
            $table->index('archive_par');
            $table->index('validation_externe_par');
            $table->index('condition_reglement_id');
            $table->index('moyen_paiement_id');
            // Index pour avoirs
            $table->index('facture_origine_id');
            $table->index('statut_avoir');
            
            $table->timestamps();
            $table->softDeletes();
        });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('factures');
    }
};

