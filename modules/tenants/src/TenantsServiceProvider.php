<?php

namespace Asnec\Tenants;

use Asnec\Tenants\App\Interfaces\TenantAdministrationInterface;
use Asnec\Tenants\App\Interfaces\TenantManagerInterface;
use Asnec\Tenants\App\Services\Dns\DnsManager;
use Asnec\Tenants\App\Services\TenantAdministrationService;
use Asnec\Tenants\App\Services\TenantManager;
use Asnec\Tenants\Console\Commands\TenantCreateCommand;
use Asnec\Tenants\Console\Commands\TenantCredentialsCommand;
use Asnec\Tenants\Console\Commands\TenantMigrateAllCommand;
use Asnec\Tenants\Console\Commands\TenantMigrateCommand;
use Asnec\Tenants\Console\Commands\TenantSetupCommand;
use Illuminate\Support\ServiceProvider;

class TenantsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/config/tenants.php', 'tenants');

        $this->loadRoutesFrom(__DIR__ . '/routes/api.php');
        $this->loadMigrationsFrom(__DIR__ . '/database/migrations');

        // Services d'infrastructure du multi-tenant.
        $this->app->singleton(TenantManager::class);
        $this->app->singleton(TenantManagerInterface::class, TenantManager::class);
        $this->app->bind(TenantAdministrationInterface::class, TenantAdministrationService::class);
        $this->app->singleton(DnsManager::class);

        if ($this->app->runningInConsole()) {
            $this->commands([
                TenantCreateCommand::class,
                TenantCredentialsCommand::class,
                TenantMigrateCommand::class,
                TenantMigrateAllCommand::class,
                TenantSetupCommand::class,
            ]);
        }
    }

    public function boot(): void
    {
        //
    }
}
