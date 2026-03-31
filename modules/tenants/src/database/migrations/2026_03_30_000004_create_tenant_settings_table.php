<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::connection('master')->hasTable('tenant_settings')) {
            return;
        }

        Schema::connection('master')->create('tenant_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('group', 60)->default('general')->comment('Famille fonctionnelle du parametre.');
            $table->string('key')->comment('Cle technique du parametre.');
            $table->json('value')->nullable()->comment('Valeur du parametre au format JSON.');
            $table->string('type', 30)->default('string')->comment('Type logique: string, boolean, integer, json.');
            $table->boolean('is_public')->default(false)->comment('Expose le parametre au front si necessaire.');
            $table->boolean('is_encrypted')->default(false)->comment('Indique si la valeur doit etre consideree sensible.');
            $table->boolean('is_active')->default(true)->comment('Permet de desactiver un parametre sans le supprimer.');
            $table->timestamps();

            $table->unique(['tenant_id', 'key']);
            $table->index(['tenant_id', 'group']);
        });
    }

    public function down(): void
    {
        Schema::connection('master')->dropIfExists('tenant_settings');
    }
};
