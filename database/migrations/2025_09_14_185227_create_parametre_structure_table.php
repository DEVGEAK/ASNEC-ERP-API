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
        Schema::create('parametre_structure', function (Blueprint $table) {
            $table->id();

            // INFORMATIONS GÉNÉRALES
            $table->string('nom_structure')->comment('Nom de la structure/entreprise');
            $table->string('sigle')->nullable()->comment('Sigle ou abréviation');
            $table->enum('type_structure', ['entreprise', 'hopital', 'laboratoire', 'clinique', 'pharmacie', 'autre'])
                  ->default('entreprise')->comment('Type de structure');
            $table->enum('statut_juridique', ['SARL', 'SA', 'ETS', 'SARLU', 'autre'])
                  ->nullable()->comment('Statut juridique');
            $table->text('description')->nullable()->comment('Description de l\'activité');
            $table->string('logo')->nullable()->comment('Chemin du logo');
            $table->string('slogan')->nullable()->comment('Slogan de l\'entreprise');

            // IDENTIFIANTS OFFICIELS
            $table->string('rccm')->nullable()->comment('Registre de Commerce et du Crédit Mobilier');
            $table->string('scient')->nullable()->comment('Système de Codification et d\'Identification des Entreprises Nationales');
            $table->string('siet')->nullable()->comment('Système d\'Identification des Entreprises Tchadiennes');
            $table->string('niu')->nullable()->comment('Numéro d\'Identification Unique');
            $table->string('numero_contribuable')->nullable()->comment('Numéro de contribuable');
            $table->string('numero_autorisation')->nullable()->comment('Numéro d\'autorisation d\'exercer');
            $table->date('date_creation')->nullable()->comment('Date de création de la structure');
            $table->date('date_autorisation')->nullable()->comment('Date d\'autorisation d\'exercer');

            // ADRESSE ET LOCALISATION
            $table->text('adresse_complete')->nullable()->comment('Adresse complète');
            $table->string('ville')->comment('Ville');
            $table->string('region')->nullable()->comment('Région');
            $table->string('pays')->default('Tchad')->comment('Pays');
            $table->string('code_postal')->nullable()->comment('Code postal');
            $table->string('boite_postale')->nullable()->comment('Boîte postale');
            $table->decimal('latitude', 10, 8)->nullable()->comment('Latitude GPS');
            $table->decimal('longitude', 11, 8)->nullable()->comment('Longitude GPS');

            // CONTACTS
            $table->string('telephone_principal')->nullable()->comment('Téléphone principal');
            $table->string('telephone_secondaire')->nullable()->comment('Téléphone secondaire');
            $table->string('whatsapp')->nullable()->comment('WhatsApp');
            $table->string('fax')->nullable()->comment('Fax');
            $table->string('email_principal')->nullable()->comment('Email principal');
            $table->string('email_secondaire')->nullable()->comment('Email secondaire');
            $table->string('site_web')->nullable()->comment('Site web');
            $table->string('facebook')->nullable()->comment('Page Facebook');
            $table->string('linkedin')->nullable()->comment('Profil LinkedIn');
            $table->string('twitter')->nullable()->comment('Compte Twitter');

            // INFORMATIONS BANCAIRES
            $table->string('nom_banque_principale')->nullable()->comment('Nom de la banque principale');
            $table->string('rib_principal')->nullable()->comment('RIB principal');
            $table->string('iban_principal')->nullable()->comment('IBAN principal');
            $table->string('swift_principal')->nullable()->comment('Code SWIFT principal');
            $table->string('nom_banque_secondaire')->nullable()->comment('Nom de la banque secondaire');
            $table->string('rib_secondaire')->nullable()->comment('RIB secondaire');
            $table->string('iban_secondaire')->nullable()->comment('IBAN secondaire');
            $table->string('swift_secondaire')->nullable()->comment('Code SWIFT secondaire');
            $table->string('mobile_money')->nullable()->comment('Numéro Mobile Money');
            $table->string('mobile_money2')->nullable()->comment('Opérateur Mobile Money');

            // RESPONSABLES
            $table->string('nom_responsable')->nullable()->comment('Nom du directeur général');
            $table->string('fonction_responsable')->nullable()->comment('Fonction du responsable');

            // PARAMÈTRES SYSTÈME
            $table->string('devise_principale')->default('XAF')->comment('Devise principale');
            $table->string('langue_principale')->default('fr')->comment('Langue principale');
            $table->string('fuseau_horaire')->default('Africa/Ndjamena')->comment('Fuseau horaire');
            $table->string('format_date')->default('d/m/Y')->comment('Format d\'affichage des dates');
            $table->string('format_heure')->default('H:i')->comment('Format d\'affichage des heures');

            // PARAMÈTRES MÉTIER
            $table->time('heure_ouverture')->nullable()->comment('Heure d\'ouverture');
            $table->time('heure_fermeture')->nullable()->comment('Heure de fermeture');

            // MÉTA-DONNÉES
            $table->boolean('is_active')->default(true)->comment('Structure active');
            $table->boolean('status_system')->default(false);
            $table->boolean('is_principale')->default(false)->comment('Structure principale du groupe');
            $table->json('configuration_modules')->nullable()->comment('Configuration des modules');

            $table->timestamps();
            $table->softDeletes();

            // INDEX
            $table->index(['type_structure', 'is_active']);
            $table->index(['ville', 'is_active']);
            $table->unique('rccm');
            $table->unique('niu');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('parametre_structure');
    }
};
