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
        // Vérifier si la table existe déjà avant de la créer
        if (Schema::hasTable('tiers')) {
            // Si la table existe, ajouter les colonnes si elles n'existent pas
            Schema::table('tiers', function (Blueprint $table) {
                if (!Schema::hasColumn('tiers', 'compte_defaut_client_id')) {
                    $table->unsignedBigInteger('compte_defaut_client_id')->nullable()->after('compte_fournisseur_id')
                        ->comment('Compte comptable par défaut pour les clients (code 411) - FK vers plan_comptable');
                }
                
                if (!Schema::hasColumn('tiers', 'compte_defaut_fournisseur_id')) {
                    $table->unsignedBigInteger('compte_defaut_fournisseur_id')->nullable()->after('compte_defaut_client_id')
                        ->comment('Compte comptable par défaut pour les fournisseurs (code 401) - FK vers plan_comptable');
                }
            });
            
            // Ajouter les index et clés étrangères si la table plan_comptable existe
            if (Schema::hasTable('plan_comptable')) {
                Schema::table('tiers', function (Blueprint $table) {
                    try {
                        if (Schema::hasColumn('tiers', 'compte_defaut_client_id')) {
                            // Ajouter l'index
                            try {
                                $table->index('compte_defaut_client_id', 'compte_defaut_client');
                            } catch (\Exception $e) {
                                // Index existe déjà, ignorer
                            }
                            
                            // Ajouter la clé étrangère
                            try {
                                $table->foreign('compte_defaut_client_id')->references('id')->on('plan_comptable')->onDelete('set null');
                            } catch (\Exception $e) {
                                // Clé étrangère existe déjà, ignorer
                            }
                        }
                        
                        if (Schema::hasColumn('tiers', 'compte_defaut_fournisseur_id')) {
                            // Ajouter l'index
                            try {
                                $table->index('compte_defaut_fournisseur_id', 'compte_defaut_fournisseur');
                            } catch (\Exception $e) {
                                // Index existe déjà, ignorer
                            }
                            
                            // Ajouter la clé étrangère
                            try {
                                $table->foreign('compte_defaut_fournisseur_id')->references('id')->on('plan_comptable')->onDelete('set null');
                            } catch (\Exception $e) {
                                // Clé étrangère existe déjà, ignorer
                            }
                        }
                    } catch (\Exception $e) {
                        // Ignorer les erreurs
                    }
                });
            }
            
            return;
        }

        Schema::create('tiers', function (Blueprint $table) {
            $table->id();
            $table->string('code_tiers', 20)->unique();
            $table->enum('type', ['CLIENT', 'FOURNISSEUR'])->default('CLIENT');
            //Fournisseur ou client enum
            $table->enum("type_tiers", ["CLIENT", "FOURNISSEUR"])->default("CLIENT");
            $table->enum('type_personne', ['PHYSIQUE', 'MORALE'])->default('MORALE');
            $table->string('raison_sociale', 200);
            $table->string('nom', 100)->nullable();
            $table->string('prenom', 100)->nullable();
            $table->text('adresse');
            //VILLE_ID
            $table->foreignId('ville_id')->nullable()->constrained('villes')->onDelete('set null');
            // Relations
            $table->foreignId('source_leads_id')->nullable()->constrained('source_leads')->onDelete('set null');
            $table->foreignId('secteur_activite_id')->nullable()->constrained('secteur_activites_tiers')->onDelete('set null');
            
            $table->string('code_postal', 10);
            $table->string('telephone', 20);
            $table->string('email', 100)->nullable();
            $table->string('telephone_secondaire', 20)->nullable()->comment('Téléphone secondaire');
            $table->string('fax', 20)->nullable()->comment('Numéro de fax');
            $table->string('site_web', 255)->nullable()->comment('URL du site web');
            $table->string('email_secondaire', 100)->nullable()->comment('Email secondaire');
            $table->string('whatsapp', 20)->nullable()->comment('Numéro WhatsApp');
            $table->string('siret', 20)->nullable();
            $table->string('numero_contribuable', 50)->nullable()->comment('Numéro contribuable fiscal');
            $table->string('rccm', 50)->nullable()->comment('Registre de Commerce et du Crédit Mobilier');
            $table->string('boite_postale', 50)->nullable()->comment('Boîte postale');
            $table->boolean('actif')->default(true);
            $table->string('source', 100)->nullable();
            $table->string('taille')->nullable(); // Taille de l'entreprise (1-5, 6-10, 11-20, 20-50, 51-100, 101 +)
            $table->date('date_premier_contact')->nullable();
            $table->date('date_derniere_action')->nullable();
            $table->date('date_derniere_commande')->nullable()->comment('Date de la dernière commande');
            $table->date('date_derniere_facture')->nullable()->comment('Date de la dernière facture');
            $table->decimal('ca_total', 15, 2)->default(0)->comment('Chiffre d\'affaires total');
            $table->text('notes')->nullable();
            
            // Comptes comptables (références vers plan_comptable)
            $table->unsignedBigInteger('compte_client_id')->nullable()->comment('Compte comptable client (ex: 411xxx) - FK vers plan_comptable');
            $table->unsignedBigInteger('compte_fournisseur_id')->nullable()->comment('Compte comptable fournisseur (ex: 401xxx) - FK vers plan_comptable');
            $table->unsignedBigInteger('compte_defaut_client_id')->nullable()->comment('Compte comptable par défaut pour les clients (code 411) - FK vers plan_comptable');
            $table->unsignedBigInteger('compte_defaut_fournisseur_id')->nullable()->comment('Compte comptable par défaut pour les fournisseurs (code 401) - FK vers plan_comptable');
            
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->unsignedBigInteger('deleted_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
            
            // Index pour améliorer les performances
            $table->index('compte_client_id', 'compte_client');
            $table->index('compte_fournisseur_id', 'compte_fournisseur');
            $table->index('compte_defaut_client_id', 'compte_defaut_client');
            $table->index('compte_defaut_fournisseur_id', 'compte_defaut_fournisseur');
        });
        
        // Foreign keys pour les comptes comptables (ajoutées conditionnellement si la table plan_comptable existe)
        if (Schema::hasTable('plan_comptable')) {
            Schema::table('tiers', function (Blueprint $table) {
                try {
                    $table->foreign('compte_client_id')->references('id')->on('plan_comptable')->onDelete('set null');
                } catch (\Exception $e) {
                    // Ignorer si la clé existe déjà
                }
                
                try {
                    $table->foreign('compte_fournisseur_id')->references('id')->on('plan_comptable')->onDelete('set null');
                } catch (\Exception $e) {
                    // Ignorer si la clé existe déjà
                }
                
                try {
                    $table->foreign('compte_defaut_client_id')->references('id')->on('plan_comptable')->onDelete('set null');
                } catch (\Exception $e) {
                    // Ignorer si la clé existe déjà
                }
                
                try {
                    $table->foreign('compte_defaut_fournisseur_id')->references('id')->on('plan_comptable')->onDelete('set null');
                } catch (\Exception $e) {
                    // Ignorer si la clé existe déjà
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tiers');
    }
};

