<?php

namespace Asnec\Messagerie;

use Asnec\Messagerie\App\Services\MessageService;
use Asnec\Messagerie\App\Services\PushNotificationService;
use Illuminate\Support\ServiceProvider;

class MessagerieServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->loadRoutesFrom(__DIR__ . '/routes/api.php');
        $this->loadMigrationsFrom(__DIR__ . '/database/migrations');

        $this->app->singleton(MessageService::class, fn () => new MessageService());
        $this->app->singleton(PushNotificationService::class, fn () => new PushNotificationService());
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        // Publier les ressources si nécessaire
        // $this->publishes([
        //     __DIR__.'/config/messagerie.php' => config_path('messagerie.php'),
        // ], 'messagerie-config');

        // Enregistrer les middlewares si nécessaire
        // $router = $this->app['router'];
        // $router->aliasMiddleware('messagerie', YourMiddleware::class);
    }
}
