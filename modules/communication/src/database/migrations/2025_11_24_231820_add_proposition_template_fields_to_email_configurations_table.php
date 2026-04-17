<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (\Illuminate\Support\Facades\DB::connection()->getDatabaseName() === config('database.connections.master.database')) { return; }
        Schema::table('email_configurations', function (Blueprint $table) {
            $table->text('proposition_email_subject')->nullable()->after('is_active');
            $table->text('proposition_email_body')->nullable()->after('proposition_email_subject');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('email_configurations', function (Blueprint $table) {
            $table->dropColumn(['proposition_email_subject', 'proposition_email_body']);
        });
    }
};
