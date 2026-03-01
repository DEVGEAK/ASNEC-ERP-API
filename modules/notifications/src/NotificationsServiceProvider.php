<?php

namespace Asnec\Notifications;

use Asnec\Notifications\App\Services\NotificationService;
use Illuminate\Support\ServiceProvider;

class NotificationsServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        // Charger les routes du module
        $this->loadRoutesFrom(__DIR__ . '/routes/api.php');

        // Charger les migrations du module
        $this->loadMigrationsFrom(__DIR__ . '/database/migrations');

        // Lier le service
        $this->app->singleton(NotificationService::class, fn ($app) => new NotificationService());
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        //
    }
}
