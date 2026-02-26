<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::rename('erp_configurations', 'settings_emails_configurations');
    }

    public function down(): void
    {
        Schema::rename('settings_emails_configurations', 'erp_configurations');
    }
};
