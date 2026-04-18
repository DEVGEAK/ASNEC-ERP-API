<?php

namespace App\Providers;

use App\Interfaces\AgentInterface;
use App\Services\AgentService;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(AgentInterface::class, AgentService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        \Asnec\Tenants\App\Models\Tenant::observe(\App\Observers\TenantObserver::class);
    }
}
