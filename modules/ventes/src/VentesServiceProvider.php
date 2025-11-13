<?php

namespace Asnec\Ventes;

use Illuminate\Support\ServiceProvider;

class VentesServiceProvider extends ServiceProvider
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

        // Enregistrer les bindings entre les interfaces et les services
        $this->app->bind(
            \Asnec\Ventes\App\Interfaces\DevisInterface::class,
            \Asnec\Ventes\App\Services\DevisService::class
        );
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        // Publier les ressources si nécessaire
        // $this->publishes([
        //     __DIR__.'/config/ventes.php' => config_path('ventes.php'),
        // ], 'ventes-config');

        // Enregistrer les middlewares si nécessaire
        // $router = $this->app['router'];
        // $router->aliasMiddleware('ventes', YourMiddleware::class);
    }
}
