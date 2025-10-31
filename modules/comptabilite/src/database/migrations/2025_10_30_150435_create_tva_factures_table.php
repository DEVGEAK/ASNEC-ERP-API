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
        Schema::create('tva_factures', function (Blueprint $table) {
            $table->id();

            // Références
            $table->unsignedBigInteger('facture_id')->comment('Référence à la facture');
            $table->unsignedBigInteger('ligne_facture_id')->nullable()->comment('Ligne spécifique si nécessaire');
            $table->foreignId('taux_tva_id')->constrained('taux_tva')->onDelete('restrict')->comment('Taux de TVA appliqué');

            // Montants
            $table->decimal('montant_base_ht', 15, 2)->comment('Montant de base HT');
            $table->decimal('montant_tva', 15, 2)->comment('Montant de TVA calculé');
            $table->decimal('taux_applique', 10, 4)->comment('Taux réel au moment de la facture');

            // Type
            $table->enum('sens', ['collectee', 'deductible'])->comment('Sens de la TVA');

            $table->timestamps();

            // Index
            $table->index('facture_id');
            $table->index('ligne_facture_id');
            $table->index('taux_tva_id');
            $table->index('sens');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tva_factures');
    }
};
