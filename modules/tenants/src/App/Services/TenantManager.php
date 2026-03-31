<?php

namespace Asnec\Tenants\App\Services;

use Asnec\Tenants\App\Interfaces\TenantManagerInterface;
use Asnec\Tenants\App\Models\Tenant;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;

class TenantManager implements TenantManagerInterface
{
    protected ?Tenant $currentTenant = null;

    public function setTenant(Tenant $tenant): void
    {
        $this->currentTenant = $tenant;

        // Remplir la connexion 'tenant' avec les credentials du client
        Config::set('database.connections.tenant', [
            'driver'         => 'mysql',
            'url'            => null,
            'host'           => $tenant->db_host,
            'port'           => $tenant->db_port,
            'database'       => $tenant->db_name,
            'username'       => $tenant->db_username,
            'password'       => $tenant->db_password ?? '',
            'unix_socket'    => '',
            'charset'        => 'utf8mb4',
            'collation'      => 'utf8mb4_unicode_ci',
            'prefix'         => '',
            'prefix_indexes' => true,
            'strict'         => true,
            'engine'         => null,
            'options'        => extension_loaded('pdo_mysql') ? array_filter([
                \PDO::MYSQL_ATTR_SSL_CA => env('MYSQL_ATTR_SSL_CA'),
            ]) : [],
        ]);

        // Purger le cache de connexion pour éviter les connexions résiduelles
        DB::purge('tenant');

        // Basculer la connexion par défaut vers le tenant
        Config::set('database.default', 'tenant');
        DB::setDefaultConnection('tenant');
    }

    public function getTenant(): ?Tenant
    {
        return $this->currentTenant;
    }

    public function hasTenant(): bool
    {
        return $this->currentTenant !== null;
    }

    public function switchToMaster(): void
    {
        Config::set('database.default', 'master');
        DB::setDefaultConnection('master');
    }

    public function switchToTenant(): void
    {
        if ($this->currentTenant) {
            Config::set('database.default', 'tenant');
            DB::setDefaultConnection('tenant');
        }
    }
}
