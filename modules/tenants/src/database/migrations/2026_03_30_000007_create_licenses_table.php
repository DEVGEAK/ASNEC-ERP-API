<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::connection('master')->hasTable('licenses')) {
            return;
        }

        Schema::connection('master')->create('licenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('plan_id')->nullable()->constrained('plans')->nullOnDelete();
            $table->foreignId('subscription_id')->nullable()->constrained('tenant_subscriptions')->nullOnDelete();
            $table->string('name')->nullable()->comment('Libelle interne de la licence.');
            $table->string('license_key')->unique()->comment('Cle unique de la licence.');
            $table->string('type', 40)->default('standard')->comment('Type de licence: standard, trial, enterprise.');
            $table->enum('status', ['draft', 'active', 'suspended', 'expired', 'revoked'])->default('draft');
            $table->boolean('is_active')->default(false)->comment('Permet de neutraliser la licence.');
            $table->unsignedSmallInteger('max_visible_modules')->nullable()->comment('Limite de modules visibles portee par la licence.');
            $table->timestamp('issued_at')->nullable();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('last_validated_at')->nullable();
            $table->json('constraints')->nullable()->comment('Contraintes complementaires de la licence.');
            $table->timestamps();

            $table->index(['tenant_id', 'status']);
            $table->index(['tenant_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::connection('master')->dropIfExists('licenses');
    }
};
