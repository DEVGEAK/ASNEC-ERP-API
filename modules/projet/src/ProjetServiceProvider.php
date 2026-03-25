<?php

namespace Asnec\Projet;

use Asnec\Projet\App\Interfaces\IProjetService;
use Asnec\Projet\App\Interfaces\IPhaseService;
use Asnec\Projet\App\Interfaces\ITacheService;
use Asnec\Projet\App\Interfaces\IJalonService;
use Asnec\Projet\App\Interfaces\IEtiquetteService;
use Asnec\Projet\App\Services\ProjetService;
use Asnec\Projet\App\Services\PhaseService;
use Asnec\Projet\App\Services\TacheService;
use Asnec\Projet\App\Services\JalonService;
use Asnec\Projet\App\Services\EtiquetteService;
use Illuminate\Support\ServiceProvider;

class ProjetServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->loadRoutesFrom(__DIR__ . '/routes/api.php');
        $this->loadMigrationsFrom(__DIR__ . '/database/migrations');

        // Liaisons Interface → Implémentation
        $this->app->bind(IProjetService::class,    ProjetService::class);
        $this->app->bind(IPhaseService::class,     PhaseService::class);
        $this->app->bind(ITacheService::class,     TacheService::class);
        $this->app->bind(IJalonService::class,     JalonService::class);
        $this->app->bind(IEtiquetteService::class, EtiquetteService::class);
    }

    public function boot(): void
    {
        //
    }
}
