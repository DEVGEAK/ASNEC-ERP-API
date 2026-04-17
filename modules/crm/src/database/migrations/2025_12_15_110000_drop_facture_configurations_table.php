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
        Schema::dropIfExists('facture_configurations');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Note: Cette migration supprime la table facture_configurations
        // qui a été remplacée par modele_factures
        // En cas de rollback, la table ne sera pas recréée automatiquement
        // car elle a été remplacée par un système plus complet
    }
};

