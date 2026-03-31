<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ajoute les colonnes de suivi DNS à la table tenants (master DB).
 *
 *  - subdomain      : sous-domaine complet attribué (ex : clienta.erp.com)
 *  - dns_status     : état de la création DNS (null | pending | created | failed)
 */
return new class extends Migration
{
    protected $connection = 'master';

    public function up(): void
    {
        Schema::connection('master')->table('tenants', function (Blueprint $table) {
            if (!Schema::connection('master')->hasColumn('tenants', 'subdomain')) {
                $table->string('subdomain', 255)->nullable()->after('custom_domain');
            }
            if (!Schema::connection('master')->hasColumn('tenants', 'dns_status')) {
                $table->enum('dns_status', ['pending', 'created', 'failed'])->nullable()->after('subdomain');
            }
        });
    }

    public function down(): void
    {
        Schema::connection('master')->table('tenants', function (Blueprint $table) {
            $table->dropColumnIfExists('subdomain');
            $table->dropColumnIfExists('dns_status');
        });
    }
};
