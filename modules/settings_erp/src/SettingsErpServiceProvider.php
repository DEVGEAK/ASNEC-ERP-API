<?php

namespace Asnec\SettingsErp;

use Illuminate\Support\ServiceProvider;

class SettingsErpServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        $this->loadRoutesFrom(__DIR__."/routes/api.php");
        $this->loadMigrationsFrom(__DIR__."/database/migrations");
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([]);

            $this->callAfterResolving('migrator', function () {
                // seeders disponibles via DatabaseSeeder ou artisan db:seed
            });
        }
    }
}
