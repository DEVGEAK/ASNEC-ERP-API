<?php

namespace Asnec\Tenants\App\Services;

use Asnec\Tenants\App\Interfaces\TenantAdministrationInterface;
use Asnec\Tenants\App\Models\License;
use Asnec\Tenants\App\Models\Plan;
use Asnec\Tenants\App\Models\Tenant;
use Asnec\Tenants\App\Models\TenantAuditLog;
use Asnec\Tenants\App\Models\TenantModule;
use Asnec\Tenants\App\Models\TenantSetting;
use Asnec\Tenants\App\Models\TenantSubscription;
use Asnec\Tenants\App\Models\TenantUser;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Service metier de gouvernance des tenants.
 *
 * Ce service encapsule les regles minimales attendues pour lancer un SaaS:
 * - activer ou desactiver un tenant
 * - attribuer un plan ou une licence
 * - limiter le nombre de modules visibles
 * - gerer quelques settings structurants
 * - tracer toutes les actions sensibles
 */
class TenantAdministrationService implements TenantAdministrationInterface
{
    /**
     * Active un tenant et retire les drapeaux de suspension.
     */
    public function activateTenant(Tenant $tenant, ?int $actorId = null, array $metadata = []): Tenant
    {
        return DB::connection('master')->transaction(function () use ($tenant, $actorId, $metadata) {
            $oldValues = $tenant->only(['status', 'is_active', 'suspended_at', 'deactivated_at']);

            $tenant->forceFill([
                'status'         => 'active',
                'is_active'      => true,
                'suspended_at'   => null,
                'deactivated_at' => null,
            ])->save();

            $this->writeAuditLog($tenant, 'tenant.activated', Tenant::class, (string) $tenant->id, [
                'actor_id'   => $actorId,
                'old_values' => $oldValues,
                'new_values' => $tenant->only(['status', 'is_active', 'suspended_at', 'deactivated_at']),
                'metadata'   => $metadata,
            ]);

            return $tenant->fresh();
        });
    }

    /**
     * Desactive techniquement un tenant.
     */
    public function deactivateTenant(Tenant $tenant, ?int $actorId = null, array $metadata = []): Tenant
    {
        return DB::connection('master')->transaction(function () use ($tenant, $actorId, $metadata) {
            $oldValues = $tenant->only(['status', 'is_active', 'deactivated_at']);

            $tenant->forceFill([
                'status'         => 'suspended',
                'is_active'      => false,
                'deactivated_at' => now(),
            ])->save();

            $this->writeAuditLog($tenant, 'tenant.deactivated', Tenant::class, (string) $tenant->id, [
                'actor_id'   => $actorId,
                'old_values' => $oldValues,
                'new_values' => $tenant->only(['status', 'is_active', 'deactivated_at']),
                'metadata'   => $metadata,
            ]);

            return $tenant->fresh();
        });
    }

    /**
     * Attribue un plan a un tenant.
     *
     * Un seul abonnement courant reste marque `is_active=true`.
     */
    public function assignPlan(Tenant $tenant, Plan $plan, array $attributes = [], ?int $actorId = null): TenantSubscription
    {
        return DB::connection('master')->transaction(function () use ($tenant, $plan, $attributes, $actorId) {
            $tenant->subscriptions()->where('is_active', true)->update(['is_active' => false]);

            $subscription = $tenant->subscriptions()->create([
                'plan_id'        => $plan->id,
                'status'         => $attributes['status'] ?? 'active',
                'is_active'      => $attributes['is_active'] ?? true,
                'starts_at'      => $attributes['starts_at'] ?? now(),
                'ends_at'        => $attributes['ends_at'] ?? null,
                'trial_ends_at'  => $attributes['trial_ends_at'] ?? null,
                'auto_renew'     => $attributes['auto_renew'] ?? false,
                'metadata'       => $attributes['metadata'] ?? null,
            ]);

            $this->writeAuditLog($tenant, 'subscription.assigned', TenantSubscription::class, (string) $subscription->id, [
                'actor_id'   => $actorId,
                'new_values' => $subscription->toArray(),
                'metadata'   => ['plan_code' => $plan->code],
            ]);

            return $subscription;
        });
    }

    /**
     * Cree ou attribue une licence active a un tenant.
     */
    public function assignLicense(Tenant $tenant, array $attributes, ?int $actorId = null): License
    {
        return DB::connection('master')->transaction(function () use ($tenant, $attributes, $actorId) {
            if (!empty($attributes['is_active'])) {
                $tenant->licenses()->where('is_active', true)->update(['is_active' => false]);
            }

            $license = $tenant->licenses()->create([
                'plan_id'             => $attributes['plan_id'] ?? null,
                'subscription_id'     => $attributes['subscription_id'] ?? null,
                'name'                => $attributes['name'] ?? null,
                'license_key'         => $attributes['license_key'],
                'type'                => $attributes['type'] ?? 'standard',
                'status'              => $attributes['status'] ?? 'active',
                'is_active'           => $attributes['is_active'] ?? true,
                'max_visible_modules' => $attributes['max_visible_modules'] ?? null,
                'issued_at'           => $attributes['issued_at'] ?? now(),
                'starts_at'           => $attributes['starts_at'] ?? now(),
                'expires_at'          => $attributes['expires_at'] ?? null,
                'last_validated_at'   => $attributes['last_validated_at'] ?? null,
                'constraints'         => $attributes['constraints'] ?? null,
            ]);

            $this->writeAuditLog($tenant, 'license.assigned', License::class, (string) $license->id, [
                'actor_id'   => $actorId,
                'new_values' => $license->toArray(),
            ]);

            return $license;
        });
    }

    /**
     * Retourne la limite applicable de modules visibles.
     *
     * Priorite appliquee:
     * 1. surcharge du tenant
     * 2. licence active
     * 3. plan de l'abonnement actif
     * 4. null = pas de limite
     */
    public function resolveVisibleModulesLimit(Tenant $tenant): ?int
    {
        $tenant->loadMissing(['licenses', 'subscriptions.plan']);

        if ($tenant->max_visible_modules !== null) {
            return (int) $tenant->max_visible_modules;
        }

        $license = $tenant->licenses
            ->where('is_active', true)
            ->sortByDesc(fn (License $item) => optional($item->starts_at)->timestamp ?? 0)
            ->first();

        if ($license && $license->max_visible_modules !== null) {
            return (int) $license->max_visible_modules;
        }

        $subscription = $tenant->subscriptions
            ->where('is_active', true)
            ->sortByDesc(fn (TenantSubscription $item) => optional($item->starts_at)->timestamp ?? 0)
            ->first();

        if ($subscription?->plan?->max_visible_modules !== null) {
            return (int) $subscription->plan->max_visible_modules;
        }

        return null;
    }

    /**
     * Compte les modules actuellement visibles pour le tenant.
     */
    public function countVisibleModules(Tenant $tenant): int
    {
        return $tenant->modules()->where('is_visible', true)->count();
    }

    /**
     * Verifie si le tenant peut rendre visibles des modules supplementaires.
     */
    public function canExposeAdditionalModule(Tenant $tenant, int $additional = 1): bool
    {
        $limit = $this->resolveVisibleModulesLimit($tenant);

        if ($limit === null) {
            return true;
        }

        return ($this->countVisibleModules($tenant) + $additional) <= $limit;
    }

    /**
     * Rend un module visible ou non pour un tenant.
     *
     * La methode bloque toute tentative de depassement de quota.
     */
    public function setModuleVisibility(
        Tenant $tenant,
        string $moduleCode,
        bool $isVisible,
        array $attributes = [],
        ?int $actorId = null
    ): TenantModule {
        return DB::connection('master')->transaction(function () use ($tenant, $moduleCode, $isVisible, $attributes, $actorId) {
            $module = $tenant->modules()->firstOrNew(['module_code' => $moduleCode]);
            $oldValues = $module->exists ? $module->toArray() : [];

            $willIncreaseVisibility = $isVisible && !$module->is_visible;
            if ($willIncreaseVisibility && !$this->canExposeAdditionalModule($tenant)) {
                throw ValidationException::withMessages([
                    'module_code' => 'La limite de modules visibles pour ce tenant a ete atteinte.',
                ]);
            }

            $module->fill([
                'license_id'       => $attributes['license_id'] ?? $module->license_id,
                'module_name'      => $attributes['module_name'] ?? $module->module_name,
                'is_visible'       => $isVisible,
                'is_enabled'       => $attributes['is_enabled'] ?? ($module->exists ? $module->is_enabled : $isVisible),
                'granted_by'       => $attributes['granted_by'] ?? 'manual',
                'source_reference' => $attributes['source_reference'] ?? null,
                'activated_at'     => $isVisible ? ($module->activated_at ?? now()) : $module->activated_at,
                'deactivated_at'   => $isVisible ? null : now(),
                'last_synced_at'   => now(),
                'metadata'         => $attributes['metadata'] ?? $module->metadata,
            ]);
            $module->tenant()->associate($tenant);
            $module->save();

            $this->writeAuditLog($tenant, 'module.visibility.updated', TenantModule::class, (string) $module->id, [
                'actor_id'   => $actorId,
                'old_values' => $oldValues,
                'new_values' => $module->toArray(),
            ]);

            return $module;
        });
    }

    /**
     * Rattache un utilisateur a la gouvernance du tenant.
     */
    public function attachUser(Tenant $tenant, array $attributes, ?int $actorId = null): TenantUser
    {
        return DB::connection('master')->transaction(function () use ($tenant, $attributes, $actorId) {
            $lookup = ['tenant_id' => $tenant->id];
            if (!empty($attributes['user_id'])) {
                $lookup['user_id'] = $attributes['user_id'];
            } elseif (!empty($attributes['email'])) {
                $lookup['email'] = $attributes['email'];
            } else {
                throw ValidationException::withMessages([
                    'tenant_user' => 'Un rattachement utilisateur requiert au minimum un user_id ou un email.',
                ]);
            }

            $tenantUser = TenantUser::query()->updateOrCreate($lookup, [
                'user_id'        => $attributes['user_id'] ?? null,
                'full_name'      => $attributes['full_name'] ?? null,
                'role'           => $attributes['role'] ?? 'member',
                'is_owner'       => $attributes['is_owner'] ?? false,
                'is_active'      => $attributes['is_active'] ?? true,
                'invited_at'     => $attributes['invited_at'] ?? null,
                'joined_at'      => $attributes['joined_at'] ?? now(),
                'deactivated_at' => $attributes['deactivated_at'] ?? null,
                'metadata'       => $attributes['metadata'] ?? null,
            ]);

            $this->writeAuditLog($tenant, 'tenant_user.attached', TenantUser::class, (string) $tenantUser->id, [
                'actor_id'   => $actorId,
                'new_values' => $tenantUser->toArray(),
            ]);

            return $tenantUser;
        });
    }

    /**
     * Defini ou met a jour un parametre du tenant.
     */
    public function setSetting(Tenant $tenant, string $key, mixed $value, array $attributes = []): TenantSetting
    {
        $existing = $tenant->settings()->where('key', $key)->first();
        $setting = $tenant->settings()->updateOrCreate(
            ['key' => $key],
            [
                'group'        => $attributes['group'] ?? 'general',
                'value'        => $value,
                'type'         => $attributes['type'] ?? $this->guessSettingType($value),
                'is_public'    => $attributes['is_public'] ?? false,
                'is_encrypted' => $attributes['is_encrypted'] ?? false,
                'is_active'    => $attributes['is_active'] ?? true,
            ]
        );

        $this->writeAuditLog($tenant, 'setting.updated', TenantSetting::class, (string) $setting->id, [
            'actor_id'   => $attributes['actor_id'] ?? null,
            'old_values' => $existing?->toArray(),
            'new_values' => $setting->toArray(),
            'metadata'   => ['key' => $key],
        ]);

        return $setting;
    }

    /**
     * Ecrit une entree de journal d'audit.
     */
    public function writeAuditLog(
        Tenant $tenant,
        string $action,
        string $targetType,
        ?string $targetId = null,
        array $payload = []
    ): TenantAuditLog {
        return $tenant->auditLogs()->create([
            'actor_id'   => Arr::get($payload, 'actor_id'),
            'actor_type' => Arr::get($payload, 'actor_type', Arr::get($payload, 'actor_id') ? 'user' : 'system'),
            'action'     => $action,
            'target_type'=> $targetType,
            'target_id'  => $targetId,
            'old_values' => Arr::get($payload, 'old_values'),
            'new_values' => Arr::get($payload, 'new_values'),
            'metadata'   => Arr::get($payload, 'metadata'),
            'ip_address' => Arr::get($payload, 'ip_address'),
            'user_agent' => Arr::get($payload, 'user_agent'),
            'created_at' => now(),
        ]);
    }

    /**
     * Deduit le type logique d'un setting.
     */
    protected function guessSettingType(mixed $value): string
    {
        return match (true) {
            is_bool($value)  => 'boolean',
            is_int($value)   => 'integer',
            is_float($value) => 'float',
            is_array($value) => 'json',
            default          => 'string',
        };
    }
}
