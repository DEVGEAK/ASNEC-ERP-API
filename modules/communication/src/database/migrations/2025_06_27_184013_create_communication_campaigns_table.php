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
        Schema::create('communication_campaigns', function (Blueprint $table) {
            $table->id();

            // Informations de base
            $table->string('name', 255); // Nom de la campagne
            $table->text('description')->nullable(); // Description détaillée
            $table->string('channel', 10); // sms, email, push

            // Template et variables
            $table->string('template_code', 100); // Template depuis config/templates.php
            $table->json('template_variables')->nullable(); // Variables communes à tous

            // Destinataires
            $table->json('recipients'); // Array des destinataires
            $table->integer('total_recipients')->default(0); // Nombre total (calculé)

            // Workflow et planification
            $table->string('status', 20)->default('draft'); // draft, scheduled, running, paused, completed, failed
            $table->timestamp('scheduled_at')->nullable(); // Lancement automatique
            $table->timestamp('started_at')->nullable(); // Démarrage effectif
            $table->timestamp('completed_at')->nullable(); // Fin de campagne

            // Compteurs temps réel
            $table->integer('sent_count')->default(0); // Messages envoyés
            $table->integer('delivered_count')->default(0); // Messages livrés
            $table->integer('failed_count')->default(0); // Messages échoués

            // Configuration d'envoi
            $table->integer('batch_size')->default(50); // Messages par lot
            $table->integer('delay_between_batches')->default(30); // Délai entre lots (secondes)

            // Coûts
            $table->decimal('estimated_cost', 10, 4)->nullable(); // Coût estimé
            $table->decimal('actual_cost', 10, 4)->nullable(); // Coût réel

            // Workflow d'approbation
            $table->boolean('requires_approval')->default(false); // Nécessite approbation
            $table->unsignedBigInteger('approved_by')->nullable(); // Qui a approuvé
            $table->timestamp('approved_at')->nullable(); // Quand approuvé
            $table->text('approval_notes')->nullable(); // Notes de l'approbateur

            // Suivi détaillé
            $table->json('progress_log')->nullable(); // Journal de progression

            // Audit
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();

            // Index pour performance
            $table->index(['status'], 'idx_campaign_status');
            $table->index(['channel'], 'idx_campaign_channel');
            $table->index(['scheduled_at'], 'idx_scheduled_campaigns'); // JOB CRON LANCEMENT
            $table->index(['created_by'], 'idx_creator_campaigns');
            $table->index(['requires_approval', 'approved_at'], 'idx_approval_workflow');
            $table->index(['template_code'], 'idx_campaign_template');

            // Contraintes
            /*$table->check("channel IN ('sms', 'email', 'push')");
            $table->check("status IN ('draft', 'scheduled', 'running', 'paused', 'completed', 'failed')");
            $table->check("total_recipients >= 0");
            $table->check("sent_count >= 0");
            $table->check("delivered_count >= 0");
            $table->check("failed_count >= 0");
            $table->check("sent_count <= total_recipients");
            $table->check("delivered_count <= sent_count");
            $table->check("batch_size > 0");
            $table->check("delay_between_batches >= 0");
            $table->check("estimated_cost >= 0");
            $table->check("actual_cost >= 0");*/

            // Clés étrangères
            $table->foreign('created_by')->references('id')->on('users')->onDelete('set null');
            $table->foreign('updated_by')->references('id')->on('users')->onDelete('set null');
            $table->foreign('approved_by')->references('id')->on('users')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('communication_campaigns');
    }
};
