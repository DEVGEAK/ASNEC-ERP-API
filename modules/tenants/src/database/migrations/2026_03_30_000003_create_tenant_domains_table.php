<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::connection('master')->hasTable('tenant_domains')) {
            return;
        }

        Schema::connection('master')->create('tenant_domains', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('domain')->unique()->comment('Domaine ou sous-domaine du tenant.');
            $table->string('type', 30)->default('custom')->comment('Type de domaine: primary, custom, sandbox.');
            $table->boolean('is_primary')->default(false)->comment('Indique le domaine principal.');
            $table->boolean('is_active')->default(true)->comment('Permet de desactiver un domaine sans le supprimer.');
            $table->timestamp('verified_at')->nullable()->comment('Date de verification du domaine.');
            $table->timestamps();

            $table->index(['tenant_id', 'is_primary']);
            $table->index(['tenant_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::connection('master')->dropIfExists('tenant_domains');
    }
};
