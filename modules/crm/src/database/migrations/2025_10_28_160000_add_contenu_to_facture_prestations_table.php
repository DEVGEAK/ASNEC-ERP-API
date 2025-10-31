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
        Schema::table('facture_prestations', function (Blueprint $table) {
            $table->text('contenu')->nullable()->after('taux_applicable');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('facture_prestations', function (Blueprint $table) {
            $table->dropColumn('contenu');
        });
    }
};

