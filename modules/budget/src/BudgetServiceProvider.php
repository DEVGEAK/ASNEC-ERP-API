<?php

namespace Asnec\Budget;

use Asnec\Budget\App\Interfaces\PlanComptableInterface;
use Asnec\Budget\App\Services\PlanComptableService;
use Illuminate\Support\ServiceProvider;

class BudgetServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        $this->loadRoutesFrom(__DIR__."/routes/api.php");
        $this->loadMigrationsFrom(__DIR__."/database/migrations");
        
        // Bind des interfaces aux services
        $this->app->bind(PlanComptableInterface::class, PlanComptableService::class);
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {

    }
}
