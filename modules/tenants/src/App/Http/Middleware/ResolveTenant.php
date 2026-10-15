<?php

namespace Asnec\Tenants\App\Http\Middleware;

use Asnec\Tenants\App\Models\Tenant;
use Asnec\Tenants\App\Services\TenantManager;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;

class ResolveTenant
{
    public function __construct(protected TenantManager $tenantManager) {}

    public function handle(Request $request, Closure $next)
    {
        // Mode mono-tenant : bypass la résolution, utilise la DB master directement
        if (config('tenants.mode') === 'single') {
            $masterConfig = config('database.connections.master');
            Config::set('database.connections.tenant', $masterConfig);
            DB::purge('tenant');
            Config::set('database.default', 'tenant');
            DB::setDefaultConnection('tenant');

            return $next($request);
        }

        $slug = $this->resolveSlug($request);

        \Illuminate\Support\Facades\Log::debug('[ResolveTenant] Slug résolu.', [
            'slug'      => $slug,
            'host'      => $request->getHost(),
            'x_tenant'  => $request->header('X-Tenant'),
        ]);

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
        // Priorité 1 : header X-Tenant (envoyé par le frontend via cookie tenant)
        // Couvre tous les cas : domaine principal, API multi-niveaux (api.erp.asnecit.com), dev local
        $headerTenant = $request->header('X-Tenant');
        if ($headerTenant) {
            return $headerTenant;
        }

        // Priorité 2 : sous-domaine direct (clientA.domaine.tld)
        // Uniquement si le host a exactement 3 segments (slug.domaine.tld)
        // Évite d'extraire "api" depuis api.prod.domaine.tld (4 segments)
        $host  = $request->getHost();
        $parts = explode('.', $host);

        if (count($parts) === 3 && !is_numeric($parts[0])) {
            return $parts[0];
        }

        return null;
    }
}
