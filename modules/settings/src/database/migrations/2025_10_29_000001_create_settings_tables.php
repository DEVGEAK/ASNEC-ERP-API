<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (\Illuminate\Support\Facades\DB::connection()->getDatabaseName() === config('database.connections.master.database')) {
            return;
        }

        // ─── Entreprises ────────────────────────────────────────────────────────
        Schema::create('entreprises', function (Blueprint $table) {
            $table->id();

            // Identification
            $table->string('identifiant', 50)->unique()->comment('Identifiant unique généré automatiquement');
            $table->string('nom_commercial', 100)->comment('Nom commercial');
            $table->string('raison_sociale', 150)->comment('Raison sociale complète');

            // Coordonnées
            $table->text('adresse')->nullable()->comment('Adresse postale complète');
            $table->string('telephone1', 30)->nullable()->comment('Téléphone principal');
            $table->string('telephone2', 30)->nullable()->comment('Téléphone secondaire');
            $table->string('email', 150)->nullable()->comment('Adresse email');
            $table->string('site_web', 255)->nullable()->comment('Site web');

            // Identifiants juridiques & fiscaux
            $table->string('numero_registre_commerce', 50)->nullable()->comment('Numéro RCCM');
            $table->string('numero_identification_fiscale', 50)->nullable()->comment('Numéro de contribuable');
            $table->string('numero_tva', 50)->nullable()->comment('Numéro d\'identification TVA');
            $table->string('scien', 50)->nullable()->comment('Numéro SCIEN');
            $table->string('sciet', 50)->nullable()->comment('Numéro SCIET');
            $table->unsignedBigInteger('statut_juridique_id')->nullable()->comment('Statut juridique');
            $table->string('regime_fiscal', 50)->nullable()->comment('Régime fiscal');
            $table->boolean('assujetti_tva')->default(false)->comment('Assujetti à la TVA');
            $table->boolean('assujetti_taxe_ca')->default(false)->comment('Assujetti à la taxe sur le CA');
            $table->decimal('ca', 15, 2)->nullable()->comment('Chiffre d\'affaires');

            // Informations financières
            $table->decimal('capital_social', 15, 2)->nullable()->comment('Capital social');
            $table->enum('devise', ['XAF', 'USD', 'EUR', 'GBP', 'CHF', 'CAD'])->default('XAF')->comment('Devise principale');
            $table->string('rib', 50)->nullable()->comment('Relevé d\'Identité Bancaire');
            $table->string('nom_banque', 150)->nullable()->comment('Nom de la banque');
            $table->string('iban', 50)->nullable()->comment('IBAN');
            $table->string('swift', 20)->nullable()->comment('Code SWIFT / BIC');

            // Exercice fiscal
            $table->string('debut_exercice_fiscal', 5)->comment('Début exercice fiscal (MM-JJ)');
            $table->string('fin_exercice_fiscal', 5)->comment('Fin exercice fiscal (MM-JJ)');
            $table->integer('duree_exercice_mois')->default(12)->comment('Durée exercice en mois');

            // Secteur d\'activité
            $table->unsignedBigInteger('secteur_activite_id')->nullable()->comment('Secteur d\'activité');

            // Comptes comptables par défaut
            $table->unsignedBigInteger('compte_client_par_defaut_id')->nullable()->comment('Compte client par défaut (ex: 411000)');
            $table->unsignedBigInteger('compte_fournisseur_par_defaut_id')->nullable()->comment('Compte fournisseur par défaut (ex: 401000)');
            $table->unsignedBigInteger('compte_achat_par_defaut_id')->nullable()->comment('Compte achat par défaut (ex: 607000)');
            $table->unsignedBigInteger('compte_vente_par_defaut_id')->nullable()->comment('Compte vente par défaut (ex: 707000)');
            $table->unsignedBigInteger('compte_tva_collectee_par_defaut_id')->nullable()->comment('Compte TVA collectée par défaut (ex: 44571)');
            $table->unsignedBigInteger('compte_tva_deductible_par_defaut_id')->nullable()->comment('Compte TVA déductible par défaut (ex: 44566)');

            $table->index('compte_client_par_defaut_id');
            $table->index('compte_fournisseur_par_defaut_id');
            $table->index('compte_achat_par_defaut_id');
            $table->index('compte_vente_par_defaut_id');
            $table->index('compte_tva_collectee_par_defaut_id');
            $table->index('compte_tva_deductible_par_defaut_id');

            $table->boolean('actif')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        // Foreign keys sur plan_comptable (ajoutées conditionnellement)
        if (Schema::hasTable('plan_comptable')) {
            Schema::table('entreprises', function (Blueprint $table) {
                foreach ([
                    'compte_client_par_defaut_id',
                    'compte_fournisseur_par_defaut_id',
                    'compte_achat_par_defaut_id',
                    'compte_vente_par_defaut_id',
                    'compte_tva_collectee_par_defaut_id',
                    'compte_tva_deductible_par_defaut_id',
                ] as $column) {
                    try {
                        $table->foreign($column)->references('id')->on('plan_comptable')->nullOnDelete();
                    } catch (\Exception $e) {}
                }
            });
        }

        // ─── Identifiants fiscaux ────────────────────────────────────────────────
        Schema::create('identifiants_fiscaux', function (Blueprint $table) {
            $table->id();
            $table->foreignId('entreprise_id')->constrained('entreprises')->cascadeOnDelete()->comment('Référence vers l\'entreprise');
            $table->string('type_identifiant', 50)->comment('RCCM, NIF, CNSS, TVA, NIU, etc.');
            $table->string('numero', 100)->comment('Numéro d\'identification');
            $table->string('organisme_emetteur', 150)->nullable()->comment('Organisme émetteur');
            $table->date('date_delivrance')->nullable()->comment('Date de délivrance');
            $table->date('date_expiration')->nullable()->comment('Date d\'expiration');
            $table->timestamps();
        });

        // ─── Documents d'entreprise ──────────────────────────────────────────────
        Schema::create('documents_entreprise', function (Blueprint $table) {
            $table->id();
            $table->foreignId('entreprise_id')->constrained('entreprises')->cascadeOnDelete()->comment('Référence vers l\'entreprise');
            $table->string('type_document', 100)->comment('Type de document');
            $table->string('nom_fichier', 255)->comment('Nom du fichier');
            $table->string('chemin_fichier')->comment('Chemin du fichier stocké');
            $table->string('extension', 10)->comment('Extension du fichier');
            $table->bigInteger('taille')->comment('Taille en octets');
            $table->text('description')->nullable()->comment('Description');
            $table->date('date_document')->nullable()->comment('Date du document');
            $table->date('date_expiration')->nullable()->comment('Date d\'expiration');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('documents_entreprise');
        Schema::dropIfExists('identifiants_fiscaux');
        Schema::dropIfExists('entreprises');
    }
};
