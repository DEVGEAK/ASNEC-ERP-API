<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (\Illuminate\Support\Facades\DB::connection()->getDatabaseName() === config('database.connections.master.database')) { return; }
        Schema::rename('erp_configurations', 'settings_emails_configurations');
    }

    public function down(): void
    {
        Schema::rename('settings_emails_configurations', 'erp_configurations');
    }
};
