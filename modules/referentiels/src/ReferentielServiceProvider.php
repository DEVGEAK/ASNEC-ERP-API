<?php
namespace Asnec\Referentiels;

use Asnec\Referentiels\App\Interfaces\IParametreStructureService;
use Asnec\Referentiels\App\Services\ParametreStructureService;
use Illuminate\Support\ServiceProvider;

class ReferentielServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        $this->loadRoutesFrom(__DIR__ . "/routes/api.php");
        $this->loadMigrationsFrom(__DIR__."/database/migrations");

        $this->app->bind(IParametreStructureService::class, ParametreStructureService::class);
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {

    }
}
