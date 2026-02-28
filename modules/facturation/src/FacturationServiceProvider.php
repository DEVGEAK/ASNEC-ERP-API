<?php

namespace Asnec\Facturation;

use Asnec\Comptabilite\App\Interfaces\Facture\IFactureCreationService;
use Asnec\Comptabilite\App\Interfaces\Facture\IFactureCalculService;
use Asnec\Comptabilite\App\Interfaces\Facture\IFactureConversionService;
use Asnec\Comptabilite\App\Interfaces\Facture\IFactureEnvoiService;
use Asnec\Comptabilite\App\Interfaces\Facture\IFactureHistoriqueService;
use Asnec\Comptabilite\App\Interfaces\Facture\IFactureModificationService;
use Asnec\Comptabilite\App\Interfaces\Facture\IFacturePrestationService;
use Asnec\Facturation\App\Interfaces\IFacturationCalculService;
use Asnec\Facturation\App\Interfaces\IFacturationConversionService;
use Asnec\Facturation\App\Interfaces\IFacturationCreationService;
use Asnec\Facturation\App\Interfaces\IFacturationDocumentService;
use Asnec\Facturation\App\Interfaces\IFacturationEnvoiService;
use Asnec\Facturation\App\Interfaces\IFacturationHistoriqueService;
use Asnec\Facturation\App\Interfaces\IFacturationModificationService;
use Asnec\Facturation\App\Interfaces\IFacturationPrestationService;
use Asnec\Facturation\App\Services\FacturationCalculService;
use Asnec\Facturation\App\Services\FacturationConversionService;
use Asnec\Facturation\App\Services\FacturationCreationService;
use Asnec\Facturation\App\Services\FacturationDocumentService;
use Asnec\Facturation\App\Services\FacturationEnvoiService;
use Asnec\Facturation\App\Services\FacturationHistoriqueService;
use Asnec\Facturation\App\Services\FacturationModificationService;
use Asnec\Facturation\App\Services\FacturationPrestationService;
use Illuminate\Support\ServiceProvider;

class FacturationServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->loadRoutesFrom(__DIR__ . '/routes/api.php');
        $this->loadMigrationsFrom(__DIR__ . '/database/migrations');

        $this->app->bind(IFacturationHistoriqueService::class, FacturationHistoriqueService::class);
        $this->app->bind(IFactureHistoriqueService::class, FacturationHistoriqueService::class);
        $this->app->bind(IFacturationEnvoiService::class, FacturationEnvoiService::class);
        $this->app->bind(IFactureEnvoiService::class, FacturationEnvoiService::class);
        $this->app->bind(IFacturationCalculService::class, FacturationCalculService::class);
        $this->app->bind(IFactureCalculService::class, FacturationCalculService::class);
        $this->app->bind(IFacturationConversionService::class, FacturationConversionService::class);
        $this->app->bind(IFactureConversionService::class, FacturationConversionService::class);
        $this->app->bind(IFacturationCreationService::class, FacturationCreationService::class);
        $this->app->bind(IFactureCreationService::class, FacturationCreationService::class);
        $this->app->bind(IFacturationModificationService::class, FacturationModificationService::class);
        $this->app->bind(IFactureModificationService::class, FacturationModificationService::class);
        $this->app->bind(IFacturationPrestationService::class, FacturationPrestationService::class);
        $this->app->bind(IFacturePrestationService::class, FacturationPrestationService::class);
        $this->app->bind(IFacturationDocumentService::class, FacturationDocumentService::class);
    }

    public function boot(): void
    {
        //
    }
}
