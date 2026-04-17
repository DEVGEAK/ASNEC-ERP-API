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
        Schema::table('communication_logs', function (Blueprint $table) {
            // Colonnes pour CRM
            $table->string('type', 20)->nullable()->after('channel'); // email, sms, appel, etc.
            $table->string('subject', 255)->nullable()->after('message'); // Sujet de l'email
            $table->unsignedBigInteger('lead_id')->nullable()->after('campaign_id'); // Lien vers le lead
            $table->unsignedBigInteger('user_id')->nullable()->after('created_by'); // Utilisateur qui a envoyé
            $table->json('metadata')->nullable()->after('provider_response'); // Métadonnées supplémentaires

            // Index pour performance
            $table->index('lead_id', 'idx_lead_communications');
            $table->index('user_id', 'idx_user_communications');
            $table->index('type', 'idx_communication_type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('communication_logs', function (Blueprint $table) {
            $table->dropIndex('idx_lead_communications');
            $table->dropIndex('idx_user_communications');
            $table->dropIndex('idx_communication_type');

            $table->dropColumn(['type', 'subject', 'lead_id', 'user_id', 'metadata']);
        });
    }
};
