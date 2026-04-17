<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Index supplémentaires pour optimisation après analyse d'usage
     */
    public function up(): void
    {
        if (\Illuminate\Support\Facades\DB::connection()->getDatabaseName() === config('database.connections.master.database')) { return; }
        Schema::table('communication_logs', function (Blueprint $table) {
            // Index composite pour statistiques par période
            $table->index(['channel', 'status', 'created_at'], 'idx_stats_period');

            // Index pour recherche par coût (facturation)
            $table->index(['cost', 'created_at'], 'idx_cost_analysis');

            // Index pour webhooks et callbacks
            $table->index(['external_id', 'provider'], 'idx_webhook_lookup');
        });

        Schema::table('communication_schedules', function (Blueprint $table) {
            // Index composite pour dashboard de monitoring
            $table->index(['status', 'priority', 'scheduled_at'], 'idx_monitoring_dashboard');

            // Index pour nettoyage des anciennes entrées
            $table->index(['status', 'created_at'], 'idx_cleanup_old');

            // Index pour retry des échecs
            $table->index(['status', 'attempts', 'max_attempts'], 'idx_retry_management');
        });

        Schema::table('communication_campaigns', function (Blueprint $table) {
            // Index pour dashboard des campagnes actives
            $table->index(['status', 'started_at'], 'idx_active_campaigns');

            // Index pour analyse des performances
            $table->index(['completed_at', 'total_recipients'], 'idx_performance_analysis');

            // Index pour campagnes en attente d'approbation
            $table->index(['requires_approval', 'approved_at', 'status'], 'idx_pending_approval');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('communication_logs', function (Blueprint $table) {
            $table->dropIndex('idx_stats_period');
            $table->dropIndex('idx_cost_analysis');
            $table->dropIndex('idx_webhook_lookup');
        });

        Schema::table('communication_schedules', function (Blueprint $table) {
            $table->dropIndex('idx_monitoring_dashboard');
            $table->dropIndex('idx_cleanup_old');
            $table->dropIndex('idx_retry_management');
        });

        Schema::table('communication_campaigns', function (Blueprint $table) {
            $table->dropIndex('idx_active_campaigns');
            $table->dropIndex('idx_performance_analysis');
            $table->dropIndex('idx_pending_approval');
        });
    }
};
