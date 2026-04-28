<?php

namespace Asnec\Settings;

use Asnec\Settings\App\Console\Commands\FontsDownloadCommand;
use Asnec\Settings\App\Interfaces\IEntrepriseService;
use Asnec\Settings\App\Services\EntrepriseService;
use Asnec\Settings\App\Services\FontEmbedService;
use Asnec\Settings\App\Services\FactureTemplateService;
use Illuminate\Support\ServiceProvider;

class SettingsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->loadRoutesFrom(__DIR__ . '/routes/api.php');
        $this->loadMigrationsFrom(__DIR__ . '/database/migrations');

        $this->app->bind(IEntrepriseService::class, EntrepriseService::class);
        $this->app->singleton(FontEmbedService::class);
        $this->app->singleton(FactureTemplateService::class);
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([FontsDownloadCommand::class]);
        }
    }
}
