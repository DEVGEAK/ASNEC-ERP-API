<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::connection('master')->hasTable('tenant_subscriptions')) {
            return;
        }

        Schema::connection('master')->create('tenant_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('plan_id')->nullable()->constrained('plans')->nullOnDelete();
            $table->enum('status', ['trial', 'active', 'suspended', 'expired', 'cancelled'])->default('trial');
            $table->boolean('is_active')->default(true)->comment('Abonnement courant exploitable ou non.');
            $table->timestamp('starts_at')->nullable()->comment('Debut de validite.');
            $table->timestamp('ends_at')->nullable()->comment('Fin theorique de validite.');
            $table->timestamp('trial_ends_at')->nullable()->comment('Fin de periode d essai.');
            $table->boolean('auto_renew')->default(false)->comment('Renouvellement automatique active.');
            $table->json('metadata')->nullable()->comment('Metadonnees de facturation ou de souscription.');
            $table->timestamps();

            $table->index(['tenant_id', 'status']);
            $table->index(['tenant_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::connection('master')->dropIfExists('tenant_subscriptions');
    }
};
