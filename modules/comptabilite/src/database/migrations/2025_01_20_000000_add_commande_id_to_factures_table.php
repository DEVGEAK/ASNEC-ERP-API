<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('factures')) {
            Schema::table('factures', function (Blueprint $table) {
                if (!Schema::hasColumn('factures', 'commande_id')) {
                    $table->unsignedBigInteger('commande_id')->nullable()->after('lead_id');
                    
                    // Ajouter la clé étrangère si la table commandes existe
                    if (Schema::hasTable('commandes')) {
                        $table->foreign('commande_id')
                            ->references('id')
                            ->on('commandes')
                            ->onDelete('set null');
                    }
                    
                    // Index pour améliorer les performances
                    $table->index('commande_id', 'factures_commande_id_index');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('factures')) {
            Schema::table('factures', function (Blueprint $table) {
                if (Schema::hasColumn('factures', 'commande_id')) {
                    // Supprimer la clé étrangère si elle existe
                    if (Schema::hasTable('commandes')) {
                        try {
                            $table->dropForeign(['commande_id']);
                        } catch (\Exception $e) {
                            // La clé étrangère n'existe peut-être pas, on continue
                        }
                    }
                    
                    try {
                        $table->dropIndex('factures_commande_id_index');
                    } catch (\Exception $e) {
                        // L'index n'existe peut-être pas, on continue
                    }
                    
                    $table->dropColumn('commande_id');
                }
            });
        }
    }
};

