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
        Schema::table('taxes_specifiques', function (Blueprint $table) {
            $table->enum('type_taxe', ['impot_societes', 'taxe_locale', 'contribution_speciale', 'autre'])
                  ->comment('Type de taxe')
                  ->change();
            
            $table->enum('base_calcul', ['resultat_net', 'chiffre_affaires', 'valeur_ajoutee', 'autre'])
                  ->comment('Base de calcul')
                  ->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('taxes_specifiques', function (Blueprint $table) {
            $table->enum('type_taxe', ['impot_benefice', 'taxe_locale', 'cotisation', 'autre'])
                  ->comment('Type de taxe')
                  ->change();
            
            $table->enum('base_calcul', ['resultat_fiscal', 'ca', 'masse_salariale', 'autre'])
                  ->comment('Base de calcul')
                  ->change();
        });
    }
};
