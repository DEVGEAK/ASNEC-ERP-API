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
        Schema::create('taxes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('entreprise_id')->constrained('entreprises')->onDelete('cascade');
            $table->string('code_taxe')->comment('Code de la taxe (TVA18, IS30, etc.)');
            $table->string('nom_taxe')->comment('Nom de la taxe');
            $table->foreignId('type_taxe_id')->nullable()->constrained('type_taxes')->onDelete('set null');
            $table->decimal('taux', 5, 2)->comment('Taux applicable (%)');
            $table->string('compte_collecte')->nullable()->comment('Compte comptable de collecte');
            $table->string('compte_deduction')->nullable()->comment('Compte comptable de déduction');
            $table->enum('periodicite', ['MENSUELLE', 'TRIMESTRIELLE', 'ANNUELLE'])->default('MENSUELLE');
            $table->text('description')->nullable()->comment('Description détaillée');
            $table->enum('statut', ['ACTIF', 'INACTIF'])->default('ACTIF');
            $table->date('date_debut_validite')->nullable()->comment('Date de début de validité');
            $table->date('date_fin_validite')->nullable()->comment('Date de fin de validité');

            // Audit
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->unsignedBigInteger('deleted_by')->nullable();

            $table->timestamps();
            $table->softDeletes();

            // Index
            $table->index('entreprise_id');
            $table->index('type_taxe_id');
            $table->index('code_taxe');
            $table->index('statut');
            $table->index('compte_collecte');
            $table->index('compte_deduction');
            $table->index('periodicite');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('taxes');
    }
};

