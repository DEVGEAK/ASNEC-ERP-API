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
        Schema::table('leads', function (Blueprint $table) {
            if (!Schema::hasColumn('leads', 'assujeti_tva')) {
                $table->boolean('assujeti_tva')->default(false)->after('email')->comment('Assujetti à la TVA');
            }
            
            if (!Schema::hasColumn('leads', 'tva_affiche_facture')) {
                $table->boolean('tva_affiche_facture')->default(false)->after('assujeti_tva')->comment('TVA affichée sur la facture');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            if (Schema::hasColumn('leads', 'tva_affiche_facture')) {
                $table->dropColumn('tva_affiche_facture');
            }
            
            if (Schema::hasColumn('leads', 'assujeti_tva')) {
                $table->dropColumn('assujeti_tva');
            }
        });
    }
};

