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
        Schema::create('statut_tiers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tiers_id');
            $table->date('date_devenir');
            $table->enum('type', ['PROSPECT', 'CLIENT', 'FOURNISSEUR']);
            $table->boolean('etat')->default(true); // actif/inactif
            $table->date('date_conversation')->nullable(); // Date de conversion
            $table->text('notes_conversion')->nullable(); // Notes sur la conversion
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();

            // Clés étrangères
            $table->foreign('tiers_id')->references('id')->on('tiers')->onDelete('cascade');
            $table->foreign('created_by')->references('id')->on('users')->onDelete('set null');
            $table->foreign('updated_by')->references('id')->on('users')->onDelete('set null');

            // Index pour optimiser les recherches
            $table->index(['tiers_id', 'type']);
            $table->index(['tiers_id', 'etat']);
            $table->index('date_devenir');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('statut_tiers');
    }
};
