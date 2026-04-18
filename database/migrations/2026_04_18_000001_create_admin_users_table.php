<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Cette migration s'exécute UNIQUEMENT sur la base master
    public function up(): void
    {
        if (\Illuminate\Support\Facades\DB::connection()->getDatabaseName() !== config('database.connections.master.database')) {
            return;
        }

        Schema::connection('master')->create('admin_users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_login_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::connection('master')->dropIfExists('admin_users');
    }
};
