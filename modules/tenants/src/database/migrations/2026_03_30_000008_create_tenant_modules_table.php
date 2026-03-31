<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::connection('master')->hasTable('tenant_modules')) {
            return;
        }

        Schema::connection('master')->create('tenant_modules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('license_id')->nullable()->constrained('licenses')->nullOnDelete();
            $table->string('module_code', 120)->comment('Code stable du module ERP.');
            $table->string('module_name')->nullable()->comment('Nom lisible du module.');
            $table->boolean('is_visible')->default(false)->comment('Visible dans la navigation ou non.');
            $table->boolean('is_enabled')->default(false)->comment('Module techniquement accessible ou non.');
            $table->string('granted_by', 30)->default('manual')->comment('Source d attribution: manual, plan, license, system.');
            $table->string('source_reference')->nullable()->comment('Reference metier eventuelle.');
            $table->timestamp('activated_at')->nullable();
            $table->timestamp('deactivated_at')->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'module_code']);
            $table->index(['tenant_id', 'is_visible']);
            $table->index(['tenant_id', 'is_enabled']);
        });
    }

    public function down(): void
    {
        Schema::connection('master')->dropIfExists('tenant_modules');
    }
};
