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

        Schema::create('regimes_tva', function (Blueprint $table) {
            $table->id();
            $table->string('identifiant', 50)->unique()->comment('Identifiant unique');
            $table->string('code_regime', 30)->unique()->comment('Code régime : REEL, SIMPLIFIE, FRANCHISE...');
            $table->string('libelle', 150)->comment('Libellé du régime');
            $table->text('description')->nullable()->comment('Description détaillée');
            $table->string('periodicite_declaration', 30)->nullable()->comment('mensuelle, trimestrielle, annuelle');
            $table->decimal('seuil_ca_minimum', 15, 2)->nullable()->comment('Seuil CA minimum');
            $table->decimal('seuil_ca_maximum', 15, 2)->nullable()->comment('Seuil CA maximum');
            $table->boolean('obligation_facturation')->default(true)->comment('Obligation d\'émettre des factures TVA');
            $table->boolean('obligation_declaration')->default(true)->comment('Obligation de déclarer la TVA');
            $table->integer('delai_paiement_jours')->default(30)->comment('Délai de paiement en jours');
            $table->boolean('actif')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('entreprise_regime_tva', function (Blueprint $table) {
            $table->id();
            $table->foreignId('entreprise_id')->constrained('entreprises')->cascadeOnDelete();
            $table->foreignId('regime_tva_id')->constrained('regimes_tva')->cascadeOnDelete();
            $table->date('date_debut')->nullable();
            $table->date('date_fin')->nullable();
            $table->boolean('actif')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('entreprise_regime_tva');
        Schema::dropIfExists('regimes_tva');
    }
};
