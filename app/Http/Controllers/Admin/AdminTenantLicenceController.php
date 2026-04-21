<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\ApiResponse;
use Asnec\Tenants\App\Models\License;
use Asnec\Tenants\App\Models\Tenant;
use Asnec\Tenants\App\Services\TenantAdministrationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AdminTenantLicenceController extends ApiResponse
{
    public function __construct(private readonly TenantAdministrationService $admin) {}

    /**
     * Liste des licences d'un tenant.
     */
    public function index(string $slug): JsonResponse
    {
        $tenant = Tenant::on('master')->where('slug', $slug)->firstOrFail();

        $licences = $tenant->licenses()
            ->with('plan:id,code,name')
            ->orderByDesc('created_at')
            ->get();

        return $this->sendSuccessResponse('Licences du tenant.', $licences->toArray());
    }

    /**
     * Crée et attribue une nouvelle licence.
     */
    public function store(Request $request, string $slug): JsonResponse
    {
        $validated = $request->validate([
            'plan_id'             => 'nullable|integer|exists:master.plans,id',
            'subscription_id'     => 'nullable|integer|exists:master.tenant_subscriptions,id',
            'name'                => 'nullable|string|max:150',
            'type'                => 'in:standard,trial,nfr,enterprise',
            'max_visible_modules' => 'nullable|integer|min:0',
            'starts_at'           => 'nullable|date',
            'expires_at'          => 'nullable|date',
        ]);

        $tenant = Tenant::on('master')->where('slug', $slug)->firstOrFail();

        try {
            $licence = $this->admin->assignLicense($tenant, array_merge($validated, [
                'license_key' => strtoupper(Str::random(8) . '-' . Str::random(8) . '-' . Str::random(8)),
                'is_active'   => true,
                'status'      => 'active',
            ]));

            return $this->sendSuccessResponse('Licence attribuée.', $licence->toArray(), 201);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Met à jour le statut d'une licence (activer / suspendre / révoquer).
     */
    public function updateStatus(Request $request, string $slug, int $licenceId): JsonResponse
    {
        $validated = $request->validate([
            'status' => 'required|in:active,suspended,revoked,expired',
        ]);

        $tenant  = Tenant::on('master')->where('slug', $slug)->firstOrFail();
        $licence = License::on('master')
            ->where('tenant_id', $tenant->id)
            ->findOrFail($licenceId);

        $isActive = $validated['status'] === 'active';

        $licence->update([
            'status'    => $validated['status'],
            'is_active' => $isActive,
        ]);

        $this->admin->writeAuditLog($tenant, 'license.status.updated', License::class, (string) $licence->id, [
            'new_values' => ['status' => $validated['status'], 'is_active' => $isActive],
        ]);

        return $this->sendSuccessResponse('Statut de la licence mis à jour.', $licence->fresh()->toArray());
    }
}
