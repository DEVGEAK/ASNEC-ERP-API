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
        Schema::create('sorties', function (Blueprint $table) {
            $table->id();
            $table->string('code_sortie', 50)->unique();
            $table->enum('type_sortie', [
                'PERTE',
                'TRANSFERT_DEPOT',
                'VENTE',
                'LIVRAISON_CHANTIER',
                'RETOUR_FOURNISSEUR',
                'CONSOMMATION',
                'AJUSTEMENT_INVENTAIRE',
                'TRANSFERT_SORTANT',
            ]);

            // Entrepôt d'origine (obligatoire)
            $table->unsignedBigInteger('id_entrepot_origine');
            // Destinations (optionnelles selon le type de sortie)
            $table->unsignedBigInteger('id_tiers_destination')->nullable(); // Client ou fournisseur
            $table->unsignedBigInteger('id_chantier_destination')->nullable(); // références departments
            $table->unsignedBigInteger('id_entrepot_destination')->nullable(); // référence departments
            $table->unsignedBigInteger('id_expression_besoin')->nullable(); // référence expressions
            $table->unsignedBigInteger('commande_id')->nullable();

            $table->enum('statut', ['IMMEDIAT', 'PROGRAMME'])->default('IMMEDIAT');

            // Dates
            $table->date('date_sortie');
            $table->date('date_debut')->nullable();
            $table->date('date_fin')->nullable();
            $table->time('heure_sortie')->nullable();
            $table->date('date_livraison_prevue')->nullable();
            $table->date('date_programme')->nullable();

            $table->enum('etat', ['BROUILLON', 'VALIDEE'])->default('BROUILLON');

            $table->text('observations')->nullable();
            $table->decimal('montant_total', 12, 2)->default(0);
            $table->string('mode_vente', 100)->nullable(); // MOBILE MONEY, CASH...

            $table->unsignedBigInteger('created_by');
            $table->unsignedBigInteger('validated_by')->nullable();
            $table->timestamp('validated_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            // Clés étrangères
            $table->foreign('id_entrepot_origine')->references('id')->on('departments')->onDelete('cascade');
            $table->foreign('id_tiers_destination')->references('id')->on('tiers')->onDelete('set null');
            $table->foreign('id_chantier_destination')->references('id')->on('departments')->onDelete('set null');
            $table->foreign('id_entrepot_destination')->references('id')->on('departments')->onDelete('set null');
            $table->foreign('id_expression_besoin')->references('id')->on('expression_besoins')->onDelete('set null');
            $table->foreign('created_by')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('validated_by')->references('id')->on('users')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sorties');
    }
};
