<?php

namespace Asnec\Communication;

use Asnec\Communication\Console\Commands\ProcessScheduledCommunicationsCommand;
use Illuminate\Support\ServiceProvider;

class CommunicationServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        // Charger les configurations
        $this->mergeConfigFrom(__DIR__ . '/config/communication.php', 'communication');
        $this->mergeConfigFrom(__DIR__.'/config/logging.php', 'logging');

        // Charger les routes et migrations
        $this->loadRoutesFrom(__DIR__."/routes/api.php");
        $this->loadMigrationsFrom(__DIR__."/database/migrations");

        // Enregistrer les services
        $this->app->singleton(\Asnec\Communication\App\Services\EmailManager::class);
        $this->app->singleton(\Asnec\Communication\App\Services\SmsManager::class);
        $this->app->singleton(\Asnec\Communication\App\Services\TemplateService::class);
        $this->app->singleton(\Asnec\Communication\App\Services\EmailService::class);
        $this->app->singleton(\Asnec\Communication\App\Services\SmsService::class);

        // Enregistrer les services de test
        $this->app->register(\Asnec\Communication\App\Providers\TestServiceProvider::class);

        if ($this->app->runningInConsole()) {
            $this->commands([
                ProcessScheduledCommunicationsCommand::class,
            ]);
        }
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        // Publier les configurations si nécessaire
        $this->publishes([
            __DIR__ . '/config/communication.php' => config_path('communication.php'),
        ], 'communication-config');
    }
}
