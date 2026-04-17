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
            $table->dropColumn([
                'proposition_email_subject',
                'proposition_email_body',
                'proposition_table_header_bg_color',
                'proposition_table_footer_bg_color'
            ]);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('email_configurations', function (Blueprint $table) {
            $table->text('proposition_email_subject')->nullable()->after('is_active');
            $table->text('proposition_email_body')->nullable()->after('proposition_email_subject');
            $table->string('proposition_table_header_bg_color', 20)->nullable()->default('#b91c1c')->after('proposition_email_body');
            $table->string('proposition_table_footer_bg_color', 20)->nullable()->default('#b91c1c')->after('proposition_table_header_bg_color');
        });
    }
};

