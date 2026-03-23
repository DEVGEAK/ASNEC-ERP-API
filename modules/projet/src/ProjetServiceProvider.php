<?php

namespace Asnec\Projet;

use Illuminate\Support\ServiceProvider;

// use Asnec\Projet\App\Interfaces\ProjetInterface;
// use Asnec\Projet\App\Services\ProjetService;

class ProjetServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->loadRoutesFrom(__DIR__ . '/routes/api.php');
        $this->loadMigrationsFrom(__DIR__ . '/database/migrations');

        // Liaisons Interface → Implémentation
        // $this->app->bind(ProjetInterface::class, ProjetService::class);
    }

    public function boot(): void
    {
        //
    }
}