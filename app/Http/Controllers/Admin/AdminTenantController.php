<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\ApiResponse;
use Asnec\Tenants\App\Models\Tenant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminTenantController extends ApiResponse
{
    public function index(Request $request): JsonResponse
    {
        $query = Tenant::on('master')->orderByDesc('created_at');

        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('slug', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        $tenants = $query
            ->with('country:id,name_fr,iso2,flag')
            ->get(['id', 'name', 'slug', 'email', 'status', 'created_at', 'trial_ends_at', 'country_id']);

        return $this->sendSuccessResponse('Liste des tenants.', $tenants->toArray());
    }

    public function show(string $slug): JsonResponse
    {
        $tenant = Tenant::on('master')
            ->with([
                'country:id,name_fr,iso2,phone_prefix,flag',
                'subscriptions.plan:id,code,name',
                'licenses',
            ])
            ->where('slug', $slug)
            ->firstOrFail();

        return $this->sendSuccessResponse('Détail du tenant.', [
            'id'                  => $tenant->id,
            'name'                => $tenant->name,
            'slug'                => $tenant->slug,
            'email'               => $tenant->email,
            'phone'               => $tenant->phone,
            'website'             => $tenant->website,
            'status'              => $tenant->status,
            'is_active'           => $tenant->is_active,
            'provisioning_status' => $tenant->provisioning_status,
            'country'             => $tenant->country,
            'db_host'             => $tenant->db_host,
            'db_port'             => $tenant->db_port,
            'db_name'             => $tenant->db_name,
            'max_visible_modules' => $tenant->max_visible_modules,
            'trial_ends_at'       => $tenant->trial_ends_at,
            'suspended_at'        => $tenant->suspended_at,
            'subscriptions'       => $tenant->subscriptions,
            'licenses'            => $tenant->licenses,
            'created_at'          => $tenant->created_at,
            'updated_at'          => $tenant->updated_at,
        ]);
    }

    public function updateStatus(Request $request, string $slug): JsonResponse
    {
        $validated = $request->validate([
            'status' => 'required|in:active,suspended,expired',
        ]);

        $tenant = Tenant::on('master')->where('slug', $slug)->firstOrFail();
        $tenant->update(['status' => $validated['status']]);

        return $this->sendSuccessResponse('Statut mis à jour.', [
            'slug'   => $tenant->slug,
            'status' => $tenant->status,
        ]);
    }
}
