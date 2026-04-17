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
        Schema::table('entreprises', function (Blueprint $table) {
            // Vérifier si capital_social existe, sinon l'ajouter
            if (!Schema::hasColumn('entreprises', 'capital_social')) {
                $table->decimal('capital_social', 15, 2)->nullable()->after('numero_tva')->comment('Montant du capital social');
            }
            
            // Ajouter les nouveaux champs
            $table->string('scien', 50)->nullable()->after('capital_social')->comment('Numéro SCIEN');
            $table->string('sciet', 50)->nullable()->after('scien')->comment('Numéro SCIET');
            $table->string('rib', 50)->nullable()->after('sciet')->comment('Relevé d\'Identité Bancaire');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('entreprises', function (Blueprint $table) {
            $table->dropColumn(['scien', 'sciet', 'rib']);
            // Ne pas supprimer capital_social car il peut exister déjà
        });
    }
};

