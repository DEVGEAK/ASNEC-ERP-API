<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\ApiResponse;
use Asnec\Tenants\App\Models\Plan;
use Asnec\Tenants\App\Models\Tenant;
use Asnec\Tenants\App\Services\TenantAdministrationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminTenantSubscriptionController extends ApiResponse
{
    public function __construct(private readonly TenantAdministrationService $admin) {}

    /**
     * Historique des abonnements d'un tenant.
     */
    public function index(string $slug): JsonResponse
    {
        $tenant = Tenant::on('master')->where('slug', $slug)->firstOrFail();

        $subscriptions = $tenant->subscriptions()
            ->with('plan:id,code,name,price,currency')
            ->orderByDesc('created_at')
            ->get();

        return $this->sendSuccessResponse('Abonnements du tenant.', $subscriptions->toArray());
    }

    /**
     * Assigne un plan (crée un nouvel abonnement actif).
     */
    public function store(Request $request, string $slug): JsonResponse
    {
        $validated = $request->validate([
            'plan_id'       => 'required|integer|exists:master.plans,id',
            'starts_at'     => 'nullable|date',
            'ends_at'       => 'nullable|date|after:starts_at',
            'trial_ends_at' => 'nullable|date',
            'auto_renew'    => 'boolean',
        ]);

        $tenant = Tenant::on('master')->where('slug', $slug)->firstOrFail();
        $plan   = Plan::on('master')->findOrFail($validated['plan_id']);

        try {
            $subscription = $this->admin->assignPlan($tenant, $plan, $validated);

            return $this->sendSuccessResponse('Plan assigné au tenant.', $subscription->toArray(), 201);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
}
