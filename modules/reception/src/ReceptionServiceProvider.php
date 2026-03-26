<?php

namespace Asnec\Reception;

use Illuminate\Support\ServiceProvider;

// use Asnec\Reception\App\Interfaces\ReceptionInterface;
// use Asnec\Reception\App\Services\ReceptionService;

class ReceptionServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->loadRoutesFrom(__DIR__ . '/routes/api.php');
        $this->loadMigrationsFrom(__DIR__ . '/database/migrations');

        // Liaisons Interface → Implémentation
        // $this->app->bind(ReceptionInterface::class, ReceptionService::class);
    }

    public function boot(): void
    {
        //
    }
}