<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (\Illuminate\Support\Facades\DB::connection()->getDatabaseName() === config('database.connections.master.database')) { return; }
        Schema::create('immobilisations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('entreprise_id');
            $table->string('reference')->nullable();
            $table->string('libelle');
            $table->text('description')->nullable();
            $table->enum('categorie', [
                'terrain',
                'batiment',
                'materiel_bureau',
                'materiel_informatique',
                'vehicule',
                'mobilier',
                'immobilisation_incorporelle',
                'autre',
            ])->default('autre');
            $table->date('date_acquisition');
            $table->date('date_mise_en_service')->nullable();
            $table->decimal('valeur_brute', 15, 2)->default(0);
            $table->decimal('taux_amortissement', 5, 2)->default(0)->comment('% annuel');
            $table->integer('duree_amortissement_ans')->default(0)->comment('Durée en années');
            $table->enum('methode_amortissement', ['lineaire', 'degressif'])->default('lineaire');
            $table->unsignedBigInteger('compte_immobilisation_id')->nullable()->comment('Compte 2xx');
            $table->unsignedBigInteger('compte_amortissement_id')->nullable()->comment('Compte 28xx');
            $table->unsignedBigInteger('compte_charge_id')->nullable()->comment('Compte 681');
            $table->unsignedBigInteger('journal_id')->nullable();
            $table->unsignedBigInteger('exercice_id')->nullable();
            $table->enum('statut', ['actif', 'cede', 'mis_au_rebut'])->default('actif');
            $table->decimal('valeur_residuelle', 15, 2)->default(0)->comment('VNC courante');
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('immobilisations');
    }
};
