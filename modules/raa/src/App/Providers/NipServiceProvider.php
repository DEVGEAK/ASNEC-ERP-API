<?php

namespace Asnec\Raa\App\Providers;

use Asnec\Raa\Nip\Service\Nip;
use Illuminate\Support\ServiceProvider;

class NipServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        $this->app->singleton("Nip",function(){
            return new Nip;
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
