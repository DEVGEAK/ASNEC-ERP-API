<?php
namespace Asnec\Raa;

use Illuminate\Support\ServiceProvider;

class ReceptionAcceuilAdmissionServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        $this->loadRoutesFrom(__DIR__."/routes/api.php");
        $this->loadMigrationsFrom(__DIR__."/database/migrations");
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {

    }
}
