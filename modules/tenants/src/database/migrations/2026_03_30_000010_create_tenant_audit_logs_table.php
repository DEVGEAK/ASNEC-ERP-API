<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::connection('master')->hasTable('tenant_audit_logs')) {
            return;
        }

        Schema::connection('master')->create('tenant_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->unsignedBigInteger('actor_id')->nullable()->comment('ID de l acteur ayant declenche l action.');
            $table->string('actor_type', 60)->default('system')->comment('Origine de l action: user, system, command.');
            $table->string('action')->comment('Action metier tracee.');
            $table->string('target_type')->comment('Type de ressource cible.');
            $table->string('target_id')->nullable()->comment('Identifiant cible serialise en texte.');
            $table->json('old_values')->nullable()->comment('Etat precedent.');
            $table->json('new_values')->nullable()->comment('Etat suivant.');
            $table->json('metadata')->nullable()->comment('Contexte libre de journalisation.');
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['tenant_id', 'action']);
            $table->index(['tenant_id', 'actor_id']);
            $table->index(['tenant_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::connection('master')->dropIfExists('tenant_audit_logs');
    }
};
