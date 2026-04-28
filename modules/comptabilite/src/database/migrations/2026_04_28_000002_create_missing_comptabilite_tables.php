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

        // ─── Taux TVA ────────────────────────────────────────────────────────────
        Schema::create('taux_tva', function (Blueprint $table) {
            $table->id();
            $table->string('identifiant', 50)->unique()->comment('Identifiant unique');
            $table->unsignedBigInteger('entreprise_id')->comment('Référence entreprise');
            $table->string('code', 30)->comment('Code du taux ex: TVA_18');
            $table->string('libelle', 150)->comment('Libellé');
            $table->decimal('taux_pourcentage', 6, 4)->comment('Taux en pourcentage ex: 18.0000');
            $table->unsignedBigInteger('compte_tva_collectee_id')->nullable()->comment('Compte TVA collectée');
            $table->unsignedBigInteger('compte_tva_deductible_id')->nullable()->comment('Compte TVA déductible');
            $table->unsignedBigInteger('compte_tva_a_decaisser_id')->nullable()->comment('Compte TVA à décaisser');
            $table->string('type_tva', 30)->nullable()->comment('NORMALE, REDUIT, SUPER_REDUIT, EXONERE');
            $table->string('nature_tva', 30)->nullable()->comment('COLLECTEE, DEDUCTIBLE');
            $table->text('description')->nullable();
            $table->date('date_debut_validite')->nullable();
            $table->date('date_fin_validite')->nullable();
            $table->boolean('par_defaut')->default(false);
            $table->boolean('actif')->default(true);
            $table->integer('ordre_affichage')->default(0);
            $table->timestamp('date_creation')->nullable();
            $table->unsignedBigInteger('cree_par')->nullable();
            $table->timestamp('date_modification')->nullable();
            $table->unsignedBigInteger('modifie_par')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('entreprise_id');
            $table->unique(['entreprise_id', 'code']);
        });

        // ─── Taxes spécifiques ───────────────────────────────────────────────────
        Schema::create('taxes_specifiques', function (Blueprint $table) {
            $table->id();
            $table->string('identifiant', 50)->unique()->comment('Identifiant unique');
            $table->unsignedBigInteger('entreprise_id')->comment('Référence entreprise');
            $table->string('code_taxe', 30)->comment('Code de la taxe');
            $table->string('libelle_taxe', 150)->comment('Libellé de la taxe');
            $table->string('type_taxe', 50)->nullable()->comment('CA, REVENU, PATRONALE...');
            $table->string('base_calcul', 50)->nullable()->comment('CHIFFRE_AFFAIRES, BENEFICE...');
            $table->decimal('taux_pourcentage', 6, 2)->nullable()->comment('Taux en %');
            $table->decimal('montant_forfaitaire', 15, 2)->nullable()->comment('Montant forfaitaire');
            $table->unsignedBigInteger('compte_charge_id')->nullable()->comment('Compte de charge');
            $table->unsignedBigInteger('compte_dette_id')->nullable()->comment('Compte de dette');
            $table->string('periodicite', 30)->nullable()->comment('mensuelle, trimestrielle, annuelle');
            $table->string('date_echeance_type', 30)->nullable();
            $table->boolean('deductible')->default(false);
            $table->boolean('actif')->default(true);
            $table->timestamp('date_creation')->nullable();
            $table->unsignedBigInteger('cree_par')->nullable();
            $table->timestamp('date_modification')->nullable();
            $table->unsignedBigInteger('modifie_par')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('entreprise_id');
        });

        // ─── Modes de règlement ──────────────────────────────────────────────────
        Schema::create('modes_reglement', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique()->comment('Code unique');
            $table->string('name', 150)->comment('Nom du mode de règlement');
            $table->string('type', 50)->nullable()->comment('Espèces, Chèque, Virement, Carte bancaire...');
            $table->integer('delai_encaissement')->default(0)->comment('Délai en jours');
            $table->decimal('frais_fixe', 10, 2)->default(0)->comment('Frais fixes');
            $table->decimal('frais_commission', 6, 4)->default(0)->comment('Commission en %');
            $table->unsignedBigInteger('journal_id')->nullable()->comment('Journal comptable associé');
            $table->string('status', 20)->default('actif')->comment('actif, inactif');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('modes_reglement');
        Schema::dropIfExists('taxes_specifiques');
        Schema::dropIfExists('taux_tva');
    }
};
