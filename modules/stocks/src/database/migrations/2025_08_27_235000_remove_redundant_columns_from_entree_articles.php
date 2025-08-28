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
        Schema::table('entree_articles', function (Blueprint $table) {
            // Supprimer les colonnes redondantes car gérées par lot_articles
            $table->dropColumn([
                'date_peremption',
                'date_fabrication', 
                'prix_achat',
                'prix_vente'
            ]);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('entree_articles', function (Blueprint $table) {
            // Recréer les colonnes si rollback
            $table->date('date_peremption')->nullable();
            $table->date('date_fabrication')->nullable();
            $table->decimal('prix_achat', 10, 2)->default(0);
            $table->decimal('prix_vente', 10, 2)->default(0);
        });
    }
};