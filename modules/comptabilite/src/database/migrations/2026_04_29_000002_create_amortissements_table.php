<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (\Illuminate\Support\Facades\DB::connection()->getDatabaseName() === config('database.connections.master.database')) { return; }
        Schema::create('amortissements', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('immobilisation_id');
            $table->unsignedBigInteger('entreprise_id');
            $table->unsignedBigInteger('exercice_id')->nullable();
            $table->integer('annee');
            $table->date('date_amortissement');
            $table->decimal('montant_amortissement', 15, 2)->default(0);
            $table->decimal('valeur_nette_avant', 15, 2)->default(0);
            $table->decimal('valeur_nette_apres', 15, 2)->default(0);
            $table->decimal('cumul_amortissements', 15, 2)->default(0);
            $table->unsignedBigInteger('ecriture_comptable_id')->nullable();
            $table->enum('statut', ['calcule', 'valide'])->default('calcule');
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->foreign('immobilisation_id')->references('id')->on('immobilisations')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('amortissements');
    }
};
