<?php

namespace Asnec\Tenants\App\Interfaces;

use Asnec\Tenants\App\Models\License;
use Asnec\Tenants\App\Models\Plan;
use Asnec\Tenants\App\Models\Tenant;
use Asnec\Tenants\App\Models\TenantAuditLog;
use Asnec\Tenants\App\Models\TenantModule;
use Asnec\Tenants\App\Models\TenantSetting;
use Asnec\Tenants\App\Models\TenantSubscription;
use Asnec\Tenants\App\Models\TenantUser;

/**
 * Contrat de gestion metier des tenants.
 *
 * Cette interface regroupe la gouvernance SaaS qui reste sur la base master:
 * activation, plans, licences, modules visibles et journalisation.
 */
interface TenantAdministrationInterface
{
    public function activateTenant(Tenant $tenant, ?int $actorId = null, array $metadata = []): Tenant;

    public function deactivateTenant(Tenant $tenant, ?int $actorId = null, array $metadata = []): Tenant;

    public function assignPlan(Tenant $tenant, Plan $plan, array $attributes = [], ?int $actorId = null): TenantSubscription;

    public function assignLicense(Tenant $tenant, array $attributes, ?int $actorId = null): License;

    public function resolveVisibleModulesLimit(Tenant $tenant): ?int;

    public function countVisibleModules(Tenant $tenant): int;

    public function canExposeAdditionalModule(Tenant $tenant, int $additional = 1): bool;

    public function setModuleVisibility(
        Tenant $tenant,
        string $moduleCode,
        bool $isVisible,
        array $attributes = [],
        ?int $actorId = null
    ): TenantModule;

    public function attachUser(Tenant $tenant, array $attributes, ?int $actorId = null): TenantUser;

    public function setSetting(Tenant $tenant, string $key, mixed $value, array $attributes = []): TenantSetting;

    public function writeAuditLog(
        Tenant $tenant,
        string $action,
        string $targetType,
        ?string $targetId = null,
        array $payload = []
    ): TenantAuditLog;
}
