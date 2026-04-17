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
        Schema::create('journaux_comptables', function (Blueprint $table) {
            $table->id();
            $table->string('identifiant', 20)->unique();
            
            // Références
            $table->foreignId('entreprise_id')->constrained('entreprises')->onDelete('cascade');
            
            // Informations de base
            $table->string('code', 10);
            $table->string('libelle', 100);
            $table->enum('type_journal', [
                'vente',
                'achat',
                'banque',
                'caisse',
                'operations_diverses',
                'a_nouveaux',
                'situation',
                'extourne'
            ]);
            
            // Comptes de contrepartie
            $table->unsignedBigInteger('compte_contrepartie_id')->nullable();
            $table->unsignedBigInteger('compte_tresorerie_id')->nullable()->comment('Compte de trésorerie spécifique (banque/caisse) depuis plan_comptable');
            $table->unsignedBigInteger('compte_defaut_tresorerie_id')->nullable()->comment('Compte de trésorerie par défaut selon le type de journal (571 pour caisse, 521 pour banque) - FK vers plan_comptable');
            
            // Paramètres de numérotation
            $table->string('prefixe_piece', 10)->nullable();
            $table->integer('numero_piece_actuel')->default(1);
            $table->string('format_numero', 50)->nullable();
            
            // Restrictions et validations
            $table->boolean('autoriser_saisie_manuelle')->default(true);
            $table->boolean('obliger_equilibre')->default(true);
            $table->boolean('obliger_piece_justificative')->default(false);
            
            // Gestion des exercices
            $table->foreignId('exercice_id')->nullable()->constrained('exercices_comptables')->onDelete('set null');
            
            // Paramètres d'affichage (VERSION COMPLÈTE)
            $table->integer('ordre_affichage')->default(0);
            $table->string('couleur', 7)->nullable();
            $table->string('icone', 50)->nullable();
            
            // État
            $table->boolean('actif')->default(true);
            $table->boolean('cloture')->default(false);
            
            // Audit
            $table->datetime('date_creation')->useCurrent();
            $table->foreignId('cree_par')->nullable()->constrained('users')->onDelete('set null');
            $table->datetime('date_modification')->nullable();
            $table->foreignId('modifie_par')->nullable()->constrained('users')->onDelete('set null');
            $table->datetime('date_cloture')->nullable();
            $table->foreignId('cloture_par')->nullable()->constrained('users')->onDelete('set null');
            
            $table->timestamps();
            
            // Index
            $table->unique(['entreprise_id', 'code']);
            $table->index('entreprise_id');
            $table->index('type_journal');
            $table->index('actif');
            $table->index('code');
        });
        
        // Ajouter les clés étrangères pour les comptes après la création de la table
        // (car plan_comptable peut ne pas exister au moment de la création de journaux_comptables)
        Schema::table('journaux_comptables', function (Blueprint $table) {
            // Clé étrangère pour compte_tresorerie_id vers plan_comptable (compte de trésorerie)
            if (Schema::hasTable('plan_comptable')) {
                try {
                    $table->foreign('compte_tresorerie_id')
                        ->references('id')
                        ->on('plan_comptable')
                        ->onDelete('set null');
                } catch (\Exception $e) {
                    // Ignorer si la clé existe déjà
                }
            }
            
            // Clé étrangère pour compte_contrepartie_id vers plan_comptable
            if (Schema::hasTable('plan_comptable')) {
                try {
                    $table->foreign('compte_contrepartie_id')
                        ->references('id')
                        ->on('plan_comptable')
                        ->onDelete('set null');
                } catch (\Exception $e) {
                    // Ignorer si la clé existe déjà
                }
            }
            
            // Clé étrangère pour compte_defaut_tresorerie_id vers plan_comptable
            if (Schema::hasTable('plan_comptable')) {
                try {
                    $table->foreign('compte_defaut_tresorerie_id')
                        ->references('id')
                        ->on('plan_comptable')
                        ->onDelete('set null');
                } catch (\Exception $e) {
                    // Ignorer si la clé existe déjà
                }
            }
            
            // Index pour les comptes
            if (Schema::hasColumn('journaux_comptables', 'compte_tresorerie_id')) {
                $table->index('compte_tresorerie_id');
            }
            if (Schema::hasColumn('journaux_comptables', 'compte_contrepartie_id')) {
                $table->index('compte_contrepartie_id');
            }
            if (Schema::hasColumn('journaux_comptables', 'compte_defaut_tresorerie_id')) {
                $table->index('compte_defaut_tresorerie_id');
            }
        });
        
        // Si la table existe déjà, ajouter les colonnes si elles n'existent pas
        if (Schema::hasTable('journaux_comptables')) {
            Schema::table('journaux_comptables', function (Blueprint $table) {
                if (!Schema::hasColumn('journaux_comptables', 'compte_defaut_tresorerie_id')) {
                    $table->unsignedBigInteger('compte_defaut_tresorerie_id')->nullable()->after('compte_tresorerie_id')
                        ->comment('Compte de trésorerie par défaut selon le type de journal (571 pour caisse, 521 pour banque) - FK vers plan_comptable');
                }
            });
            
            // Ajouter les index et clés étrangères si la table plan_comptable existe
            if (Schema::hasTable('plan_comptable')) {
                Schema::table('journaux_comptables', function (Blueprint $table) {
                    try {
                        if (Schema::hasColumn('journaux_comptables', 'compte_defaut_tresorerie_id')) {
                            // Ajouter l'index
                            try {
                                $table->index('compte_defaut_tresorerie_id', 'compte_defaut_tresorerie');
                            } catch (\Exception $e) {
                                // Index existe déjà, ignorer
                            }
                            
                            // Ajouter la clé étrangère
                            try {
                                $table->foreign('compte_defaut_tresorerie_id')->references('id')->on('plan_comptable')->onDelete('set null');
                            } catch (\Exception $e) {
                                // Clé étrangère existe déjà, ignorer
                            }
                        }
                    } catch (\Exception $e) {
                        // Ignorer les erreurs
                    }
                });
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('journaux_comptables');
    }
};

