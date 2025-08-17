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
            $table->decimal('prix_achat', 10, 2)->default(0)->after('quantite_restant');
            $table->decimal('prix_vente', 10, 2)->default(0)->after('prix_achat');
            $table->date('date_peremption')->nullable()->after('prix_vente');
            $table->date('date_fabrication')->nullable()->after('date_peremption');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('entree_articles', function (Blueprint $table) {
            $table->dropColumn(['prix_achat', 'prix_vente', 'date_peremption', 'date_fabrication']);
        });
    }
};