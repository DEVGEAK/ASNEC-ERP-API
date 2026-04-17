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
        if (\Illuminate\Support\Facades\DB::connection()->getDatabaseName() === config('database.connections.master.database')) { return; }
        // Vérifier si le champ existe déjà
        if (Schema::hasColumn('factures', 'montant_impute_avoir')) {
            // Le champ existe, on vérifie juste le commentaire
            Schema::table('factures', function (Blueprint $table) {
                $table->decimal('montant_impute_avoir', 20, 2)
                      ->default(0.00)
                      ->comment('Montant avoir déjà imputé sur autres factures (valeur POSITIVE)')
                      ->change();
            });
        } else {
            // Le champ n'existe pas, on le crée
            Schema::table('factures', function (Blueprint $table) {
                $table->decimal('montant_impute_avoir', 20, 2)
                      ->default(0.00)
                      ->after('statut_avoir')
                      ->comment('Montant avoir déjà imputé sur autres factures (valeur POSITIVE)');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Ne pas supprimer le champ car il est nécessaire
        // Juste modifier le commentaire si nécessaire
    }
};
