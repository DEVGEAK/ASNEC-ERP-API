<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Connexion à la master DB — les tables de gouvernance tenants y résident.
     */
    protected $connection = 'master';

    public function up(): void
    {
        Schema::connection('master')->table('tenants', function (Blueprint $table) {
            if (!Schema::connection('master')->hasColumn('tenants', 'provisioning_status')) {
                $table->enum('provisioning_status', ['pending', 'provisioning', 'ready', 'failed'])
                      ->default('ready')
                      ->after('status');
            }

            if (!Schema::connection('master')->hasColumn('tenants', 'provisioning_error')) {
                $table->text('provisioning_error')->nullable()->after('provisioning_status');
            }

            if (!Schema::connection('master')->hasColumn('tenants', 'custom_domain')) {
                $table->string('custom_domain')->nullable()->unique()->after('provisioning_error');
            }
        });
    }

    public function down(): void
    {
        Schema::connection('master')->table('tenants', function (Blueprint $table) {
            if (Schema::connection('master')->hasColumn('tenants', 'custom_domain')) {
                $table->dropUnique(['custom_domain']);
                $table->dropColumn('custom_domain');
            }

            if (Schema::connection('master')->hasColumn('tenants', 'provisioning_error')) {
                $table->dropColumn('provisioning_error');
            }

            if (Schema::connection('master')->hasColumn('tenants', 'provisioning_status')) {
                $table->dropColumn('provisioning_status');
            }
        });
    }
};
