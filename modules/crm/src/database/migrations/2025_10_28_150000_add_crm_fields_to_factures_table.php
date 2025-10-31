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
        Schema::table('factures', function (Blueprint $table) {
            // Ajout des colonnes CRM
            $table->unsignedBigInteger('opportunite_id')->nullable()->after('reception_id');
            $table->unsignedBigInteger('tiers_id')->nullable()->after('opportunite_id');
            $table->unsignedBigInteger('lead_id')->nullable()->after('tiers_id');
            
            // Ajout des clés étrangères
            $table->foreign('opportunite_id')->references('id')->on('opportunites')->nullOnDelete();
            $table->foreign('tiers_id')->references('id')->on('tiers')->nullOnDelete();
            $table->foreign('lead_id')->references('id')->on('leads')->nullOnDelete();
            
            // Index pour améliorer les performances
            $table->index('opportunite_id');
            $table->index('tiers_id');
            $table->index('lead_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('factures', function (Blueprint $table) {
            // Supprimer les clés étrangères d'abord
            $table->dropForeign(['opportunite_id']);
            $table->dropForeign(['tiers_id']);
            $table->dropForeign(['lead_id']);
            
            // Supprimer les index
            $table->dropIndex(['opportunite_id']);
            $table->dropIndex(['tiers_id']);
            $table->dropIndex(['lead_id']);
            
            // Supprimer les colonnes
            $table->dropColumn(['opportunite_id', 'tiers_id', 'lead_id']);
        });
    }
};

