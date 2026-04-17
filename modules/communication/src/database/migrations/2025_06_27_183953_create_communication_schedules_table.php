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
        Schema::create('communication_schedules', function (Blueprint $table) {
            $table->id();

            // Informations de base
            $table->string('channel', 10); // sms, email, push
            $table->string('recipient', 255); // Destinataire

            // Template et variables
            $table->string('template_code', 100); // Clé depuis config/templates.php
            $table->json('template_variables'); // Variables pour le rendu

            // Planification
            $table->timestamp('scheduled_at'); // Quand envoyer
            $table->string('status', 20)->default('pending'); // pending, processing, sent, failed, cancelled

            // Système de retry
            $table->integer('attempts')->default(0); // Tentatives effectuées
            $table->integer('max_attempts')->default(3); // Limite de tentatives

            // Priorité
            $table->string('priority', 10)->default('normal'); // low, normal, high, urgent

            // Prévisualisation et contexte
            $table->text('message_preview')->nullable(); // Aperçu du message rendu
            $table->string('reference_type', 255)->nullable(); // appointment, exam, prescription
            $table->unsignedBigInteger('reference_id')->nullable(); // ID de l'objet référencé

            // Traitement
            $table->timestamp('processed_at')->nullable(); // Dernière tentative de traitement
            $table->text('error_message')->nullable(); // Erreur de traitement

            // Audit
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();

            // Index CRITIQUES pour performance des jobs CRON
            $table->index(['status', 'scheduled_at'], 'idx_ready_to_send'); // JOB CRON PRINCIPAL
            $table->index(['channel', 'status'], 'idx_channel_status');
            $table->index(['priority', 'scheduled_at'], 'idx_priority_schedule');
            $table->index(['reference_type', 'reference_id'], 'idx_reference');
            $table->index(['template_code'], 'idx_template_code');
            $table->index(['created_by'], 'idx_created_by');

            // Contraintes
            /*$table->check("channel IN ('sms', 'email', 'push')");
            $table->check("status IN ('pending', 'processing', 'sent', 'failed', 'cancelled')");
            $table->check("priority IN ('low', 'normal', 'high', 'urgent')");
            $table->check("attempts <= max_attempts");
            $table->check("max_attempts > 0");*/

            // Clés étrangères
            $table->foreign('created_by')->references('id')->on('users')->onDelete('set null');
            $table->foreign('updated_by')->references('id')->on('users')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('communication_schedules');
    }
};
