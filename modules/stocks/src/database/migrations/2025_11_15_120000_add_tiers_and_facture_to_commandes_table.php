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
        Schema::table('commandes', function (Blueprint $table) {
            // Ajouter tiers_id si elle n'existe pas
            if (!Schema::hasColumn('commandes', 'tiers_id')) {
                $table->foreignId('tiers_id')
                    ->nullable()
                    ->after('fournisseur_id')
                    ->constrained('tiers')
                    ->nullOnDelete();
            }

            // Ajouter facture_id seulement si la table factures existe
            if (!Schema::hasColumn('commandes', 'facture_id') && Schema::hasTable('factures')) {
                $table->foreignId('facture_id')
                    ->nullable()
                    ->after('tiers_id')
                    ->constrained('factures')
                    ->nullOnDelete();
            } elseif (!Schema::hasColumn('commandes', 'facture_id')) {
                // Si la table factures n'existe pas encore, ajouter juste la colonne sans clé étrangère
                $table->unsignedBigInteger('facture_id')
                    ->nullable()
                    ->after('tiers_id');
            }
        });

        // Si la table factures existe maintenant, ajouter la clé étrangère si elle n'existe pas
        if (Schema::hasTable('factures') && Schema::hasColumn('commandes', 'facture_id')) {
            Schema::table('commandes', function (Blueprint $table) {
                // Vérifier si la clé étrangère n'existe pas déjà
                $foreignKeys = Schema::getConnection()
                    ->select("SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE 
                              WHERE TABLE_SCHEMA = DATABASE() 
                              AND TABLE_NAME = 'commandes' 
                              AND CONSTRAINT_NAME = 'commandes_facture_id_foreign'");
                
                if (empty($foreignKeys)) {
                    $table->foreign('facture_id')
                        ->references('id')
                        ->on('factures')
                        ->nullOnDelete();
                }
            });
        }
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

