<?php

namespace Asnec\Tenants\App\Interfaces;

use Asnec\Tenants\App\Models\Tenant;

interface TenantManagerInterface
{
    public function setTenant(Tenant $tenant): void;

    public function getTenant(): ?Tenant;

    public function hasTenant(): bool;

    public function switchToMaster(): void;

    public function switchToTenant(): void;
}
