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
        Schema::create('communication_logs', function (Blueprint $table) {
            $table->id();

            // Informations de base
            $table->string('channel', 10); // sms, email, push
            $table->string('provider', 50); // wirepick, twilio, smtp, sendgrid
            $table->string('recipient', 255); // phone, email, device_token
            $table->text('message'); // Message final envoyé

            // Template et variables
            $table->string('template_code', 100)->nullable(); // Clé depuis config/templates.php
            $table->json('template_variables')->nullable(); // Variables utilisées

            // Statut et tracking
            $table->string('status', 20)->default('pending'); // pending, sent, delivered, failed
            $table->string('external_id', 255)->nullable(); // ID du provider (msgid)
            $table->json('provider_response')->nullable(); // Réponse complète du provider
            $table->text('error_message')->nullable(); // Message d'erreur détaillé

            // Timestamps de cycle de vie
            $table->timestamp('sent_at')->nullable(); // Quand envoyé
            $table->timestamp('delivered_at')->nullable(); // Quand livré (webhook)
            $table->timestamp('failed_at')->nullable(); // Quand échoué

            // Coût et campagne
            $table->decimal('cost', 8, 4)->nullable(); // Coût en euros
            $table->string('campaign_id', 255)->nullable(); // ID campagne si applicable

            // Audit
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            // Index pour performance
            $table->index(['channel', 'status'], 'idx_channel_status');
            $table->index(['recipient', 'channel'], 'idx_recipient_channel');
            $table->index(['template_code'], 'idx_template_usage');
            $table->index(['campaign_id'], 'idx_campaign_logs');
            $table->index(['created_at'], 'idx_created_at');
            $table->index(['external_id'], 'idx_external_id');
            $table->index(['status'], 'idx_status');

            // Contraintes
            //$table->check("channel IN ('sms', 'email', 'push')");
            //$table->check("status IN ('pending', 'sent', 'delivered', 'failed')");

            // Clé étrangère
            $table->foreign('created_by')->references('id')->on('users')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('communication_logs');
    }
};
