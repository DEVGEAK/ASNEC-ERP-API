<?php

namespace Asnec\Tenants\App\Traits;

use Asnec\Tenants\App\Models\Tenant;
use Asnec\Tenants\App\Services\TenantManager;

/**
 * À utiliser sur tout job qui interroge la DB tenant.
 *
 * 1. Le job capture le slug au moment du dispatch (contexte HTTP, tenant déjà résolu).
 * 2. Le slug est sérialisé dans le payload de la queue.
 * 3. À l'exécution du job, bootTenant() recharge la connexion avant tout accès DB.
 *
 * Usage dans un job :
 *
 *   use TenantAwareJob;
 *
 *   public function __construct(...)
 *   {
 *       $this->captureTenant(); // toujours en dernier dans le constructeur
 *   }
 *
 *   public function handle(): void
 *   {
 *       $this->bootTenant(); // toujours en premier dans handle()
 *       // ... logique métier
 *   }
 */
trait TenantAwareJob
{
    public string $tenantSlug = '';

    /**
     * À appeler à la fin du constructeur du job (pendant la requête HTTP).
     * Capture le slug du tenant courant dans le payload.
     */
    protected function captureTenant(): void
    {
        $tenant = app(TenantManager::class)->getTenant();

        if ($tenant) {
            $this->tenantSlug = $tenant->slug;
        }
    }

    /**
     * À appeler en première ligne de handle().
     * Recharge la connexion DB vers le bon tenant.
     *
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException
     */
    protected function bootTenant(): void
    {
        if ($this->tenantSlug === '') {
            throw new \RuntimeException(
                'TenantAwareJob : tenantSlug est vide. ' .
                'Appelez captureTenant() dans le constructeur du job.'
            );
        }

        $tenant = Tenant::where('slug', $this->tenantSlug)->firstOrFail();
        app(TenantManager::class)->setTenant($tenant);
    }
}
