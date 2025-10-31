<?php
namespace Asnec\Referentiels;

use Asnec\Referentiels\App\Interfaces\AssistantConsultationInterface;
use Asnec\Referentiels\App\Services\AssistantConsultationService;
use Asnec\Referentiels\App\Interfaces\SourceProtocoleInterface;
use Asnec\Referentiels\App\Services\SourceProtocoleService;
use Asnec\Referentiels\App\Interfaces\VersionProtocoleInterface;
use Asnec\Referentiels\App\Services\VersionProtocoleService;
use Asnec\Referentiels\App\Interfaces\ProtocoleInterface;
use Asnec\Referentiels\App\Services\ProtocoleService;
use Asnec\Referentiels\App\Interfaces\SymptomeAnalysisInterface;
use Asnec\Referentiels\App\Services\SymptomeAnalysisService;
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

        // Bind des interfaces aux services
        $this->app->bind(AssistantConsultationInterface::class, AssistantConsultationService::class);
        $this->app->bind(SourceProtocoleInterface::class, SourceProtocoleService::class);
        $this->app->bind(VersionProtocoleInterface::class, VersionProtocoleService::class);
        $this->app->bind(ProtocoleInterface::class, ProtocoleService::class);
        $this->app->bind(SymptomeAnalysisInterface::class, SymptomeAnalysisService::class);
        $this->app->bind(IParametreStructureService::class, ParametreStructureService::class);
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {

    }
}
