<?php

namespace Asnec\Tenants\App\Http\Middleware;

use Asnec\Tenants\App\Models\Tenant;
use Asnec\Tenants\App\Services\TenantManager;
use Closure;
use Illuminate\Http\Request;

class ResolveTenant
{
    public function __construct(protected TenantManager $tenantManager) {}

    public function handle(Request $request, Closure $next)
    {
        $slug = $this->resolveSlug($request);

        if (!$slug) {
            return response()->json([
                'status' => false,
                'msg'    => 'Tenant non identifié. Utilisez un sous-domaine ou le header X-Tenant.',
            ], 400);
        }

        // Tenant::$connection = 'master' garantit que cette requête
        // interroge toujours la master DB, quelle que soit la connexion par défaut
        $tenant = Tenant::where('slug', $slug)->first();

        if (!$tenant) {
            return response()->json([
                'status' => false,
                'msg'    => 'Tenant introuvable.',
            ], 403);
        }

        if ($tenant->status !== 'active') {
            return response()->json([
                'status' => false,
                'msg'    => 'Ce compte est suspendu ou expiré. Contactez le support.',
            ], 403);
        }

        // Bascule la connexion par défaut vers la DB du tenant
        $this->tenantManager->setTenant($tenant);

        return $next($request);
    }

    private function resolveSlug(Request $request): ?string
    {
        $host  = $request->getHost();
        $parts = explode('.', $host);

        // Sous-domaine : clientA.erp.com → ['clientA', 'erp', 'com'] → 'clientA'
        // localhost ou 127.0.0.1 → pas de sous-domaine → fallback sur X-Tenant
        if (count($parts) >= 3 && !is_numeric($parts[0])) {
            return $parts[0];
        }

        // Fallback pour développement local
        return $request->header('X-Tenant');
    }
}
