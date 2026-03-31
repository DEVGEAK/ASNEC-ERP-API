<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::connection('master')->hasTable('tenants')) {
            return;
        }

        Schema::connection('master')->table('tenants', function (Blueprint $table) {
            if (!Schema::connection('master')->hasColumn('tenants', 'legal_name')) {
                $table->string('legal_name')->nullable()->after('name')
                    ->comment('Nom juridique complet du tenant.');
            }

            if (!Schema::connection('master')->hasColumn('tenants', 'phone')) {
                $table->string('phone', 30)->nullable()->after('email')
                    ->comment('Telephone de contact principal du tenant.');
            }

            if (!Schema::connection('master')->hasColumn('tenants', 'country_code')) {
                $table->string('country_code', 2)->nullable()->after('phone')
                    ->comment('Code ISO du pays du tenant.');
            }

            if (!Schema::connection('master')->hasColumn('tenants', 'currency_code')) {
                $table->string('currency_code', 3)->default('XOF')->after('country_code')
                    ->comment('Devise de reference du tenant.');
            }

            if (!Schema::connection('master')->hasColumn('tenants', 'timezone')) {
                $table->string('timezone')->default('Africa/Lagos')->after('currency_code')
                    ->comment('Fuseau horaire par defaut du tenant.');
            }

            if (!Schema::connection('master')->hasColumn('tenants', 'is_active')) {
                $table->boolean('is_active')->default(true)->after('status')
                    ->comment('Permet de couper techniquement l acces du tenant.');
            }

            if (!Schema::connection('master')->hasColumn('tenants', 'max_visible_modules')) {
                $table->unsignedSmallInteger('max_visible_modules')->nullable()->after('is_active')
                    ->comment('Surcharge directe de la limite de modules visibles.');
            }

            if (!Schema::connection('master')->hasColumn('tenants', 'suspended_at')) {
                $table->timestamp('suspended_at')->nullable()->after('trial_ends_at')
                    ->comment('Date de suspension administrative du tenant.');
            }

            if (!Schema::connection('master')->hasColumn('tenants', 'deactivated_at')) {
                $table->timestamp('deactivated_at')->nullable()->after('suspended_at')
                    ->comment('Date de desactivation technique du tenant.');
            }

            if (!Schema::connection('master')->hasColumn('tenants', 'notes')) {
                $table->text('notes')->nullable()->after('deactivated_at')
                    ->comment('Notes internes de gestion du tenant.');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::connection('master')->hasTable('tenants')) {
            return;
        }

        Schema::connection('master')->table('tenants', function (Blueprint $table) {
            foreach ([
                'legal_name',
                'phone',
                'country_code',
                'currency_code',
                'timezone',
                'is_active',
                'max_visible_modules',
                'suspended_at',
                'deactivated_at',
                'notes',
            ] as $column) {
                if (Schema::connection('master')->hasColumn('tenants', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
