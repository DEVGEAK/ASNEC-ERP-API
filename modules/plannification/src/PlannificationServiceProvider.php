<?php

namespace Asnec\Plannification;

use Illuminate\Support\ServiceProvider;

class PlannificationServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        // Charger les routes du module
        $this->loadRoutesFrom(__DIR__."/routes/api.php");

        // Charger les migrations du module
        $this->loadMigrationsFrom(__DIR__."/database/migrations");

        // Vous pouvez également enregistrer des services ici
        // $this->app->singleton(SomeService::class, function ($app) {
        //     return new SomeService();
        // });
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        // Publier les ressources si nécessaire
        // $this->publishes([
        //     __DIR__.'/config/plannification.php' => config_path('plannification.php'),
        // ], 'plannification-config');

        // Enregistrer les middlewares si nécessaire
        // $router = $this->app['router'];
        // $router->aliasMiddleware('plannification', YourMiddleware::class);
    }
}
