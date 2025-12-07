<?php

namespace Asnec\Stocks;

use Asnec\Stocks\App\Interfaces\PrestationInterface;
use Asnec\Stocks\App\Services\PrestationService;
use Asnec\Stocks\App\Interfaces\ArticleInterface;
use Asnec\Stocks\App\Services\ArticleService;
use Asnec\Stocks\App\Interfaces\ServiceInterface;
use Asnec\Stocks\App\Services\ServiceService;
use Illuminate\Support\ServiceProvider;

class StocksServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        $this->loadRoutesFrom(__DIR__ . "/routes/api.php");
        $this->loadMigrationsFrom(__DIR__."/database/migrations");

        // Bind des interfaces aux services
        $this->app->bind(PrestationInterface::class, PrestationService::class);
        $this->app->bind(ArticleInterface::class, ArticleService::class);
        $this->app->bind(ServiceInterface::class, ServiceService::class);
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {

    }
}
