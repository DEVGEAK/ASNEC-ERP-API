<?php

namespace Asnec\Recettes;

use Illuminate\Support\ServiceProvider;

class RecettesServiceProvider extends ServiceProvider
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
