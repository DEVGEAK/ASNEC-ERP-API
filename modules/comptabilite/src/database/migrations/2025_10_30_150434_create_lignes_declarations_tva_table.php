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
        Schema::create('lignes_declarations_tva', function (Blueprint $table) {
            $table->id();

            // Références
            $table->foreignId('declaration_tva_id')->constrained('declarations_tva')->onDelete('cascade')->comment('Référence vers la déclaration');

            // Numérotation et classification
            $table->integer('numero_ligne')->comment('Numéro d\'ordre de la ligne');
            $table->string('code_rubrique', 20)->comment('Code rubrique formulaire (A1, B2, C3, etc.)');
            $table->string('libelle_rubrique', 200)->comment('Libellé de la rubrique');

            // Type de ligne
            $table->enum('type_ligne', ['collectee', 'deductible', 'credit', 'solde', 'autre'])->comment('Type de ligne');

            // Taux et comptes
            $table->foreignId('taux_tva_id')->nullable()->constrained('taux_tva')->onDelete('set null')->comment('Taux de TVA concerné');
            $table->unsignedBigInteger('compte_comptable_id')->nullable()->comment('Compte comptable concerné');

            // Montants
            $table->decimal('base_ht', 15, 2)->nullable()->comment('Base hors taxe');
            $table->decimal('montant_tva', 15, 2)->comment('Montant de TVA');

            $table->text('commentaire')->nullable()->comment('Commentaire');

            $table->timestamps();

            // Index
            $table->index('declaration_tva_id');
            $table->index('type_ligne');
            $table->index('taux_tva_id');
            $table->index('numero_ligne');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lignes_declarations_tva');
    }
};
