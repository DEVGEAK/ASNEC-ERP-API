<?php

namespace Asnec\Etablissement;

use Illuminate\Support\ServiceProvider;

class EtablissementServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        $this->loadRoutesFrom(__DIR__ . "/routes/api.php");
        $this->loadMigrationsFrom(__DIR__."/database/migrations");
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        // Enregistrer les commandes Artisan
        if ($this->app->runningInConsole()) {
            $this->commands([
                \Asnec\Etablissement\App\Console\Commands\DemoEtablissementCommand::class,
            ]);
        }
    }
}

