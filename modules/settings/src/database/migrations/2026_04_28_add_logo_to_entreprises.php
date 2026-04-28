<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('entreprises', function (Blueprint $table) {
            $table->string('logo_path')->nullable()->after('couleur_facture')
                ->comment('Chemin du logo dans le disque public (logos/entreprises/{id}/logo.ext)');
        });
    }

    public function down(): void
    {
        Schema::table('entreprises', function (Blueprint $table) {
            $table->dropColumn('logo_path');
        });
    }
};
