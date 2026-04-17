<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (\Illuminate\Support\Facades\DB::connection()->getDatabaseName() === config('database.connections.master.database')) { return; }
        Schema::connection('master')->table('tenants', function (Blueprint $table) {
            $table->text('db_password')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::connection('master')->table('tenants', function (Blueprint $table) {
            $table->string('db_password')->nullable()->change();
        });
    }
};
