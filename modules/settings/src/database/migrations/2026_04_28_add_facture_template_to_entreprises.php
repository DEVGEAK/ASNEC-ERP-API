<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('entreprises', function (Blueprint $table) {
            $table->tinyInteger('modele_facture')->default(1)->after('actif')
                ->comment('Numéro du modèle de facture (1-6)');
            $table->string('couleur_facture', 7)->default('#1d8ce0')->after('modele_facture')
                ->comment('Couleur principale du modèle de facture (hex)');
        });
    }

    public function down(): void
    {
        Schema::table('entreprises', function (Blueprint $table) {
            $table->dropColumn(['modele_facture', 'couleur_facture']);
        });
    }
};
