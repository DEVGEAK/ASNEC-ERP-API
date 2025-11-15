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
        Schema::table('commandes', function (Blueprint $table) {
            $table->foreignId('tiers_id')
                ->nullable()
                ->after('fournisseur_id')
                ->constrained('tiers')
                ->nullOnDelete();

            $table->foreignId('facture_id')
                ->nullable()
                ->after('tiers_id')
                ->constrained('factures')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('commandes', function (Blueprint $table) {
            $table->dropForeign(['tiers_id']);
            $table->dropForeign(['facture_id']);
            $table->dropColumn(['tiers_id', 'facture_id']);
        });
    }
};

