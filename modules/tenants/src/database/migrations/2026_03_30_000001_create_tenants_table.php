<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Cette migration s'exécute TOUJOURS sur la connexion 'master'
    // même si tenant:migrate a basculé la connexion par défaut vers 'tenant'.
    // Le guard hasTable évite l'erreur lors de tenant:migrate
    // (la table existe déjà dans master, on skip silencieusement).
    public function up(): void
    {
        if (Schema::connection('master')->hasTable('tenants')) {
            return;
        }

        Schema::connection('master')->create('tenants', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug', 150)->unique();
            $table->string('email')->nullable();
            $table->string('db_host')->default('127.0.0.1');
            $table->unsignedSmallInteger('db_port')->default(3306);
            $table->string('db_name');
            $table->string('db_username');
            $table->string('db_password')->nullable();
            $table->enum('status', ['active', 'suspended', 'expired'])->default('active');
            $table->timestamp('trial_ends_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::connection('master')->dropIfExists('tenants');
    }
};
