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
        Schema::create('paiements', function (Blueprint $table) {
            $table->id();
            $table->string("ref")->nullable()->unique()->index();
            $table->unsignedBigInteger('facture_id')->nullable();
            $table->unsignedBigInteger('moyen_paiement_id')->nullable();
            $table->dateTime('date_paiement')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('tiers_id')->nullable();
            $table->unsignedBigInteger('journal_id')->nullable();
            $table->enum('etat', ['brouillon', 'reconcilie', 'valide', 'envoye'])->default('brouillon');
            $table->unsignedBigInteger('entreprise_id')->nullable();
            $table->enum('type', ['entrant', 'sortant'])->default('entrant');
            $table->decimal('montant', 20, 2)->default(0);
            $table->enum('mode', ['NA','espece', 'cheque', 'virement', 'mobile money'])->default('NA');
            $table->text('note')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            // Clés étrangères
            $table->foreign('facture_id')->references('id')->on('factures')->nullOnDelete();
            $table->foreign('moyen_paiement_id')->references('id')->on('moyen_paiement')->nullOnDelete();
            $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
            $table->foreign('updated_by')->references('id')->on('users')->nullOnDelete();
            $table->foreign('tiers_id')->references('id')->on('tiers')->nullOnDelete();
            $table->foreign('journal_id')->references('id')->on('journaux_comptables')->nullOnDelete();
            $table->foreign('entreprise_id')->references('id')->on('entreprises')->nullOnDelete();

            // Index
            $table->index('facture_id');
            $table->index('date_paiement');
            $table->index('moyen_paiement_id');
            $table->index('tiers_id');
            $table->index('journal_id');
            $table->index('entreprise_id');
            $table->index('etat');
            $table->index('type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('paiements');
    }
};

