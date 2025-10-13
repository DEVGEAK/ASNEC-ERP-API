<?php

namespace App\Providers;

use Asnec\Budgetaire\App\Interfaces\DocumentStrategiqueInterface;
use Asnec\Budgetaire\App\Services\DocumentStrategiqueService;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(
            DocumentStrategiqueInterface::class,
            DocumentStrategiqueService::class
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Enregistrer les commandes personnalisées
        if ($this->app->runningInConsole()) {
            $this->commands([
                \App\Console\Commands\GeneratePatientsCommand::class,
                \App\Console\Commands\GenerateMedicalDataCommand::class,
                \App\Console\Commands\GeneratePropositionHypotheseCommand::class,
                \App\Console\Commands\GenerateArticleServiceCommand::class,
                \App\Console\Commands\GenerateAssistantConsultationCommand::class,
                \App\Console\Commands\GenerateConsultationCommand::class,
            ]);
        }
    }
}
