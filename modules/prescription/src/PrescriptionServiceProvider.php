<?php

namespace Asnec\Prescription;

use Illuminate\Support\ServiceProvider;

// use Asnec\Prescription\App\Interfaces\PrescriptionInterface;
// use Asnec\Prescription\App\Services\PrescriptionService;

class PrescriptionServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->loadRoutesFrom(__DIR__ . '/routes/api.php');
        $this->loadMigrationsFrom(__DIR__ . '/database/migrations');

        // Liaisons Interface → Implémentation
        // $this->app->bind(PrescriptionInterface::class, PrescriptionService::class);
    }

    public function boot(): void
    {
        //
    }
}