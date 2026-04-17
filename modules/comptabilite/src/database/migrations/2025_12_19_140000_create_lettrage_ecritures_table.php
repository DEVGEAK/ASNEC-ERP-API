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
        Schema::create('lettrage_ecritures', function (Blueprint $table) {
            $table->id();
            
            // Références
            $table->unsignedBigInteger('lettrage_id')->comment('Lettre de lettrage');
            $table->unsignedBigInteger('ecriture_comptable_id')->comment('Écriture comptable lettrée');
            
            // Montant lettré pour cette écriture (peut être partiel)
            $table->decimal('montant_lettre', 20, 2)->default(0)->comment('Montant de l\'écriture qui a été lettré (peut être partiel)');
            
            // Sens de l'écriture dans le lettrage
            $table->enum('sens', ['debit', 'credit'])->comment('Sens de l\'écriture : débit ou crédit');
            
            // Date de lettrage de cette écriture
            $table->dateTime('date_lettrage')->comment('Date à laquelle cette écriture a été lettrée');
            
            // Métadonnées
            $table->unsignedBigInteger('created_by')->nullable()->comment('Utilisateur ayant effectué le lettrage');
            $table->timestamps();
            
            // Clés étrangères
            $table->foreign('lettrage_id')->references('id')->on('lettrages')->onDelete('cascade');
            $table->foreign('ecriture_comptable_id')->references('id')->on('ecritures_comptables')->onDelete('cascade');
            $table->foreign('created_by')->references('id')->on('users')->onDelete('set null');
            
            // Index
            $table->index('lettrage_id');
            $table->index('ecriture_comptable_id');
            $table->unique(['lettrage_id', 'ecriture_comptable_id'], 'lettrage_ecriture_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lettrage_ecritures');
    }
};

