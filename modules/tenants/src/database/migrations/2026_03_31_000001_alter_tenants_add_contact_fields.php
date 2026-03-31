<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'master';

    public function up(): void
    {
        Schema::connection('master')->table('tenants', function (Blueprint $table) {
            if (!Schema::connection('master')->hasColumn('tenants', 'phone')) {
                $table->string('phone', 20)->nullable()->after('email');
            }

            if (!Schema::connection('master')->hasColumn('tenants', 'website')) {
                $table->string('website')->nullable()->after('phone');
            }

            if (!Schema::connection('master')->hasColumn('tenants', 'country')) {
                $table->string('country', 100)->nullable()->after('website');
            }
        });
    }

    public function down(): void
    {
        Schema::connection('master')->table('tenants', function (Blueprint $table) {
            foreach (['country', 'website', 'phone'] as $col) {
                if (Schema::connection('master')->hasColumn('tenants', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
