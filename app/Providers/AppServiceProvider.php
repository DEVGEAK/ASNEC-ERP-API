<?php

namespace App\Providers;

use App\Interfaces\AgentInterface;
use App\Services\AgentService;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(AgentInterface::class, AgentService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Enregistrer les commandes personnalisées
        if ($this->app->runningInConsole()) {
            $this->commands([
                \App\Console\Commands\GenerateMedicalDataCommand::class,
                \App\Console\Commands\GeneratePropositionHypotheseCommand::class,
                \App\Console\Commands\GenerateArticleServiceCommand::class,
            ]);
        }
    }
}
