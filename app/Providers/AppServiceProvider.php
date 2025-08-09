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
        //
    }
}
