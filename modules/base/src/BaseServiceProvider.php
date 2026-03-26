<?php

namespace Asnec\Base;

use Illuminate\Support\ServiceProvider;

use Asnec\Base\App\Interfaces\EquipeInterface;
use Asnec\Base\App\Services\EquipeService;

class BaseServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->loadRoutesFrom(__DIR__ . '/routes/api.php');
        $this->loadMigrationsFrom(__DIR__ . '/database/migrations');

        // Liaisons Interface → Implémentation
        $this->app->bind(EquipeInterface::class, EquipeService::class);
    }

    public function boot(): void
    {
        //
    }
}