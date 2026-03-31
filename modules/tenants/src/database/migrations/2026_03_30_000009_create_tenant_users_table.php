<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::connection('master')->hasTable('tenant_users')) {
            return;
        }

        Schema::connection('master')->create('tenant_users', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->unsignedBigInteger('user_id')->nullable()->comment('Reference technique vers un user si disponible.');
            $table->string('email')->nullable()->comment('Email de rattachement ou d invitation.');
            $table->string('full_name')->nullable()->comment('Nom complet de l utilisateur.');
            $table->string('role', 60)->default('member')->comment('Role de gouvernance dans le tenant.');
            $table->boolean('is_owner')->default(false)->comment('Identifie le proprietaire metier du tenant.');
            $table->boolean('is_active')->default(true)->comment('Permet de couper l acces sans supprimer le lien.');
            $table->timestamp('invited_at')->nullable();
            $table->timestamp('joined_at')->nullable();
            $table->timestamp('deactivated_at')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'user_id']);
            $table->index(['tenant_id', 'is_active']);
            $table->unique(['tenant_id', 'email']);
        });
    }

    public function down(): void
    {
        Schema::connection('master')->dropIfExists('tenant_users');
    }
};
