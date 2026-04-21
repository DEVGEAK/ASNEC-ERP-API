<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\ApiResponse;
use Asnec\Tenants\App\Models\Plan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminPlanController extends ApiResponse
{
    public function index(): JsonResponse
    {
        $plans = Plan::on('master')
            ->orderBy('sort_order')
            ->orderBy('price')
            ->get();

        return $this->sendSuccessResponse('Catalogue des plans.', $plans->toArray());
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code'                => 'required|string|max:50|unique:master.plans,code',
            'name'                => 'required|string|max:100',
            'description'         => 'nullable|string',
            'price'               => 'required|numeric|min:0',
            'currency'            => 'nullable|string|size:3',
            'billing_cycle'       => 'nullable|in:monthly,yearly,lifetime',
            'max_users'           => 'nullable|integer|min:0',
            'max_visible_modules' => 'nullable|integer|min:0',
            'features'            => 'nullable|array',
            'is_active'           => 'boolean',
            'sort_order'          => 'nullable|integer',
        ]);

        $plan = Plan::create($validated);

        return $this->sendSuccessResponse('Plan créé.', $plan->toArray(), 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $plan = Plan::on('master')->findOrFail($id);

        $validated = $request->validate([
            'name'                => 'sometimes|string|max:100',
            'description'         => 'nullable|string',
            'price'               => 'sometimes|numeric|min:0',
            'currency'            => 'nullable|string|size:3',
            'billing_cycle'       => 'nullable|in:monthly,yearly,lifetime',
            'max_users'           => 'nullable|integer|min:0',
            'max_visible_modules' => 'nullable|integer|min:0',
            'features'            => 'nullable|array',
            'is_active'           => 'boolean',
            'sort_order'          => 'nullable|integer',
        ]);

        $plan->update($validated);

        return $this->sendSuccessResponse('Plan mis à jour.', $plan->fresh()->toArray());
    }

    public function destroy(int $id): JsonResponse
    {
        $plan = Plan::on('master')->findOrFail($id);

        // Désactivation douce : on n'efface jamais un plan qui a des abonnements
        $plan->update(['is_active' => false]);

        return $this->sendSuccessResponse('Plan désactivé.', []);
    }
}
