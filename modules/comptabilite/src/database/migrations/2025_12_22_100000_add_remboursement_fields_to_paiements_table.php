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
        Schema::table('paiements', function (Blueprint $table) {
            // Champs de remboursement
            $table->decimal('montant_rembourse', 20, 2)
                  ->default(0)
                  ->after('montant_restant')
                  ->comment('Montant remboursé (si annulation)');
            
            $table->datetime('date_remboursement')
                  ->nullable()
                  ->after('montant_rembourse');
            
            $table->text('motif_annulation')
                  ->nullable()
                  ->after('date_remboursement');
            
            // Index pour performance
            $table->index(['tiers_id', 'type_paiement', 'montant_restant'], 'idx_acomptes_disponibles_v2');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('paiements', function (Blueprint $table) {
            $table->dropIndex('idx_acomptes_disponibles_v2');
            $table->dropColumn([
                'montant_rembourse',
                'date_remboursement',
                'motif_annulation'
            ]);
        });
    }
};
