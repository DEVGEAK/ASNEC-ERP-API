<?php

namespace Asnec\Base;

use Asnec\Base\App\Interfaces\EquipeInterface;
use Asnec\Base\App\Services\EquipeService;
use Illuminate\Support\ServiceProvider;

class BaseServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->loadRoutesFrom(__DIR__ . '/routes/api.php');
        $this->loadMigrationsFrom(__DIR__ . '/database/migrations');

        $this->app->bind(EquipeInterface::class, EquipeService::class);
    }

    public function boot(): void
    {
        //
    }
}
