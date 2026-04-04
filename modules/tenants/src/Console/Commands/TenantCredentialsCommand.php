<?php

namespace Asnec\Tenants\Console\Commands;

use Asnec\Tenants\App\Models\Tenant;
use Illuminate\Console\Command;

class TenantCredentialsCommand extends Command
{
    protected $signature = 'tenant:credentials {slug : Slug du tenant}';

    protected $description = 'Affiche les credentials MySQL déchiffrés d\'un tenant (nécessite APP_KEY)';

    public function handle(): int
    {
        $slug   = $this->argument('slug');
        $tenant = Tenant::where('slug', $slug)->first();

        if (!$tenant) {
            $this->error("Tenant '{$slug}' introuvable.");
            return self::FAILURE;
        }

        $this->newLine();
        $this->line("  <fg=cyan>Tenant</> : {$tenant->name} (ID: {$tenant->id})");
        $this->line("  <fg=cyan>Statut</> : {$tenant->status} / provisioning: {$tenant->provisioning_status}");
        $this->newLine();
        $this->line("  <fg=yellow>DB Host</> : {$tenant->db_host}:{$tenant->db_port}");
        $this->line("  <fg=yellow>DB Name</> : {$tenant->db_name}");
        $this->line("  <fg=yellow>DB User</> : {$tenant->db_username}");
        $this->line("  <fg=yellow>DB Pass</> : {$tenant->db_password}");
        $this->newLine();
        $this->line("  <fg=gray>Connexion rapide :</>");
        $this->line("  mysql -h {$tenant->db_host} -P {$tenant->db_port} -u {$tenant->db_username} -p'{$tenant->db_password}' {$tenant->db_name}");
        $this->newLine();

        return self::SUCCESS;
    }
}
