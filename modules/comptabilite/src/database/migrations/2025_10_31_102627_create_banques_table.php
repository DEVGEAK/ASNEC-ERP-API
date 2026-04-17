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
        Schema::create('banques', function (Blueprint $table) {
            $table->id();
            
            // Identifiant unique
            $table->string('identifiant', 50)->unique()->comment('Identifiant unique');
            
            // Code banque (généré automatiquement, mais peut être fourni)
            $table->string('code_banque', 10)->unique()->comment('Code abrégé (BGFI, MUCODEC, etc.)');
            
            // Informations de base
            $table->string('nom_banque', 150)->comment('Nom complet de la banque');
            $table->string('sigle', 20)->nullable()->comment('Sigle officiel');
            
            // Codes externes
            $table->string('code_swift', 11)->nullable()->comment('Code SWIFT/BIC de la banque');
            $table->string('code_banque_centrale', 10)->nullable()->comment('Code auprès Banque Centrale');
            
            // Référence vers pays (table pays du module CRM)
            // Note: Pas de contrainte de clé étrangère car la table pays est dans un autre module
            $table->unsignedBigInteger('pays_id')->comment('Pays de la banque');
            
            // Informations de contact
            $table->text('adresse')->nullable()->comment('Adresse du siège');
            $table->string('telephone', 20)->nullable()->comment('Téléphone');
            $table->string('site_web', 150)->nullable()->comment('Site web');
            $table->string('logo', 255)->nullable()->comment('Chemin vers le logo');
            
            // Paramètres
            $table->boolean('est_active')->default(true)->comment('Banque active');
            $table->integer('ordre_affichage')->default(0)->comment('Ordre d\'affichage');
            
            // Audit
            $table->datetime('date_creation')->useCurrent()->comment('Date de création');
            
            $table->timestamps();
            $table->softDeletes();
            
            // Index
            $table->index('code_banque');
            $table->index('pays_id');
            $table->index('est_active');
            $table->index('ordre_affichage');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('banques');
    }
};
