<?php

namespace Asnec\Depenses;

use Illuminate\Support\ServiceProvider;

class DepenseServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        $this->loadRoutesFrom(__DIR__."/routes/api.php");
        $this->loadMigrationsFrom(__DIR__."/database/migrations");
        $this->loadMigrationsFrom(__DIR__."/database/seeders");
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        //
    }
}
