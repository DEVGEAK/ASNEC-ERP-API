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
        Schema::table('facture_prestation_taxes', function (Blueprint $table) {
            $table->unsignedBigInteger('taxe_pos_fiscale_id')->nullable()->after('taxe_id')->comment('ID de position_fiscale_taxe si la taxe provient d\'une position fiscale');
            $table->decimal('tau_spf_position', 5, 2)->nullable()->after('taux')->comment('Taux spécifique de la position fiscale si applicable');
            
            // Foreign key
            $table->foreign('taxe_pos_fiscale_id')->references('id')->on('position_fiscale_taxe')->nullOnDelete();
            
            // Index
            $table->index('taxe_pos_fiscale_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('facture_prestation_taxes', function (Blueprint $table) {
            $table->dropForeign(['taxe_pos_fiscale_id']);
            $table->dropIndex(['taxe_pos_fiscale_id']);
            $table->dropColumn(['taxe_pos_fiscale_id', 'tau_spf_position']);
        });
    }
};
