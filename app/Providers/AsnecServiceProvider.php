<?php

namespace App\Providers;

use Asnec\Service\ASNEC;
use Illuminate\Support\ServiceProvider;

class AsnecServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        $this->app->singleton('ASNEC', function () {
            return new ASNEC();
        });
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        //
    }
}
