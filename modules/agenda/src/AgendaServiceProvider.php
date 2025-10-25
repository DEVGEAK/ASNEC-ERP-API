<?php

namespace Asnec\Agenda;

use Illuminate\Support\ServiceProvider;

class AgendaServiceProvider extends ServiceProvider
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

        // Enregistrer les services avec leurs interfaces
        $this->app->bind(
            \Asnec\Agenda\App\Interfaces\IEvenementAgendaService::class,
            \Asnec\Agenda\App\Services\EvenementAgendaService::class
        );

        $this->app->bind(
            \Asnec\Agenda\App\Interfaces\IRappelService::class,
            \Asnec\Agenda\App\Services\RappelService::class
        );
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        // Publier les ressources si nécessaire
        // $this->publishes([
        //     __DIR__.'/config/agenda.php' => config_path('agenda.php'),
        // ], 'agenda-config');

        // Enregistrer les middlewares si nécessaire
        // $router = $this->app['router'];
        // $router->aliasMiddleware('agenda', YourMiddleware::class);
    }
}
