<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\ApiResponse;
use Asnec\Tenants\App\Models\Tenant;
use Asnec\Tenants\App\Services\TenantAdministrationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminTenantModuleController extends ApiResponse
{
    /**
     * Liste des modules ERP disponibles dans la plateforme.
     * Ces codes sont la référence partagée par tous les modules Laravel.
     */
    private const ERP_MODULES = [
        ['code' => 'crm',          'name' => 'CRM & Clients'],
        ['code' => 'sales',        'name' => 'Ventes & Devis'],
        ['code' => 'purchases',    'name' => 'Achats & Fournisseurs'],
        ['code' => 'inventory',    'name' => 'Stock & Inventaire'],
        ['code' => 'accounting',   'name' => 'Comptabilité'],
        ['code' => 'hr',           'name' => 'Ressources humaines'],
        ['code' => 'payroll',      'name' => 'Paie'],
        ['code' => 'projects',     'name' => 'Gestion de projets'],
        ['code' => 'timesheet',    'name' => 'Feuilles de temps'],
        ['code' => 'assets',       'name' => 'Immobilisations'],
        ['code' => 'maintenance',  'name' => 'Maintenance'],
        ['code' => 'helpdesk',     'name' => 'Helpdesk & Support'],
        ['code' => 'documents',    'name' => 'Gestion documentaire'],
        ['code' => 'ecommerce',    'name' => 'E-commerce'],
        ['code' => 'pos',          'name' => 'Point de vente'],
        ['code' => 'analytics',    'name' => 'Analytique & BI'],
        ['code' => 'integrations', 'name' => 'Intégrations'],
    ];

    public function __construct(private readonly TenantAdministrationService $admin) {}

    /**
     * Retourne tous les modules ERP avec l'état du tenant.
     */
    public function index(string $slug): JsonResponse
    {
        $tenant = Tenant::on('master')->where('slug', $slug)->firstOrFail();

        $tenantModules = $tenant->modules()
            ->get()
            ->keyBy('module_code');

        $modules = collect(self::ERP_MODULES)->map(function ($module) use ($tenantModules) {
            $tm = $tenantModules->get($module['code']);
            return [
                'code'           => $module['code'],
                'name'           => $module['name'],
                'is_visible'     => $tm?->is_visible ?? false,
                'is_enabled'     => $tm?->is_enabled ?? false,
                'granted_by'     => $tm?->granted_by,
                'activated_at'   => $tm?->activated_at,
                'deactivated_at' => $tm?->deactivated_at,
            ];
        });

        $limit   = $this->admin->resolveVisibleModulesLimit($tenant);
        $visible = $this->admin->countVisibleModules($tenant);

        return $this->sendSuccessResponse('Modules du tenant.', [
            'modules'        => $modules,
            'visible_count'  => $visible,
            'visible_limit'  => $limit,
            'can_add_more'   => $limit === null || $visible < $limit,
        ]);
    }

    /**
     * Met à jour la visibilité d'un ou plusieurs modules en masse.
     *
     * Body: { "modules": [{ "code": "crm", "is_visible": true }, ...] }
     */
    public function bulkUpdate(Request $request, string $slug): JsonResponse
    {
        $validated = $request->validate([
            'modules'              => 'required|array|min:1',
            'modules.*.code'       => 'required|string',
            'modules.*.is_visible' => 'required|boolean',
        ]);

        $tenant = Tenant::on('master')->where('slug', $slug)->firstOrFail();
        $errors = [];

        foreach ($validated['modules'] as $item) {
            try {
                $this->admin->setModuleVisibility($tenant, $item['code'], $item['is_visible']);
            } catch (\Exception $e) {
                $errors[$item['code']] = $e->getMessage();
            }
        }

        if (!empty($errors)) {
            return $this->sendErrorResponse('Certains modules n\'ont pas pu être mis à jour.', $errors, 422);
        }

        return $this->sendSuccessResponse('Modules mis à jour.', []);
    }
}
