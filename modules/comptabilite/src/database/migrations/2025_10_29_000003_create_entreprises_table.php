<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (\Illuminate\Support\Facades\DB::connection()->getDatabaseName() === config('database.connections.master.database')) { return; }
        Schema::create('entreprises', function (Blueprint $table) {
            $table->id();
            $table->string('identifiant', 50)->unique()->comment('Identifiant unique de la societe');
            $table->string('nom_commercial', 100)->comment('Nom commercial de entreprise');
            $table->string('raison_sociale', 150)->comment('Raison sociale complete');
            $table->string('numero_registre_commerce', 50)->nullable()->comment('Numero RCCM');
            $table->string('numero_identification_fiscale', 50)->nullable()->comment('Numero de contribuable');
            $table->string('numero_tva', 50)->nullable()->comment('Numero identification TVA');
            $table->decimal('capital_social', 15, 2)->nullable()->comment('Montant du capital social');
            $table->foreignId('statut_juridique_id')->nullable()->constrained('statuts_juridiques')->nullOnDelete()->comment('Reference au statut juridique');
            $table->string('debut_exercice_fiscal', 5)->comment('Format MM-JJ ex: 01-01');
            $table->string('fin_exercice_fiscal', 5)->comment('Format MM-JJ ex: 12-31');
            $table->integer('duree_exercice_mois')->default(12)->comment('Duree de exercice en mois 12 ou 18');
            $table->foreignId('secteur_activite_id')->nullable()->constrained('secteur_activites_tiers')->nullOnDelete()->comment('Reference au secteur activite');
            $table->string('regime_fiscal', 50)->nullable()->comment('Regime fiscal reel normal reel simplifie etc');
            $table->boolean('assujetti_tva')->default(false)->comment('OUI NON');
            $table->boolean('actif')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('entreprises');
    }
};

