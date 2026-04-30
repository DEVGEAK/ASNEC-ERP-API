<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (\Illuminate\Support\Facades\DB::connection()->getDatabaseName() === config('database.connections.master.database')) { return; }

        Schema::create('releves_bancaires', function (Blueprint $table) {
            $table->id();

            $table->foreignId('entreprise_id')->constrained('entreprises')->onDelete('cascade');
            $table->foreignId('compte_bancaire_id')->constrained('comptes_bancaires')->onDelete('cascade');

            // Période du relevé
            $table->date('date_debut')->comment('Début de la période du relevé');
            $table->date('date_fin')->comment('Fin de la période du relevé');

            // Soldes issus du relevé bancaire papier/électronique
            $table->decimal('solde_ouverture', 15, 2)->default(0)->comment('Solde de début de période (relevé banque)');
            $table->decimal('solde_fermeture', 15, 2)->default(0)->comment('Solde de fin de période (relevé banque)');

            // Statut
            $table->enum('statut', ['brouillon', 'valide'])->default('brouillon');

            // Validation
            $table->foreignId('valide_par')->nullable()->constrained('users')->onDelete('set null');
            $table->dateTime('date_validation')->nullable();

            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->onDelete('set null');
            $table->foreignId('updated_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();

            $table->index('entreprise_id');
            $table->index('compte_bancaire_id');
            $table->index(['date_debut', 'date_fin']);
            $table->index('statut');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('releves_bancaires');
    }
};
