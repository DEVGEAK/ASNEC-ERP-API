<?php

namespace Asnec\Courrier;

use Illuminate\Support\ServiceProvider;

// use Asnec\Courrier\App\Interfaces\CourrierInterface;
// use Asnec\Courrier\App\Services\CourrierService;

class CourrierServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->loadRoutesFrom(__DIR__ . '/routes/api.php');
        $this->loadMigrationsFrom(__DIR__ . '/database/migrations');

        // Liaisons Interface → Implémentation
        // $this->app->bind(CourrierInterface::class, CourrierService::class);
    }

    public function boot(): void
    {
        //
    }
}