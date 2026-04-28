<?php

namespace Asnec\Tenants\Console\Commands;

use Asnec\Tenants\App\Models\Tenant;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;

class TenantMigrateAllCommand extends Command
{
    protected $signature = 'tenant:migrate-all
                            {--fresh : Supprime toutes les tables avant de migrer}
                            {--seed : Lance tous les seeders (DatabaseSeeder) après la migration}
                            {--setup-seed : Lance uniquement les seeders de setup — sans users, départements, modules ni permissions}';

    protected $description = 'Exécute les migrations sur toutes les bases de données des tenants actifs';

    public function handle(): int
    {
        $tenants = Tenant::where('status', 'active')->get();

        if ($tenants->isEmpty()) {
            $this->warn("Aucun tenant actif trouvé.");
            return self::SUCCESS;
        }

        $this->info("Migration de {$tenants->count()} tenant(s)...");
        $this->newLine();

        $errors = [];

        foreach ($tenants as $tenant) {
            $this->line("  → {$tenant->name} (slug: {$tenant->slug}, DB: {$tenant->db_name})");

            $params = ['slug' => $tenant->slug];
            if ($this->option('fresh'))      $params['--fresh']      = true;
            if ($this->option('seed'))       $params['--seed']       = true;
            if ($this->option('setup-seed')) $params['--setup-seed'] = true;

            $exitCode = Artisan::call('tenant:migrate', $params);

            if ($exitCode !== self::SUCCESS) {
                $errors[] = $tenant->slug;
                $this->error("    Échec pour {$tenant->slug}");
            } else {
                $this->info("    OK");
            }
        }

        $this->newLine();

        if (!empty($errors)) {
            $this->error("Migrations échouées pour : " . implode(', ', $errors));
            return self::FAILURE;
        }

        $this->info("Toutes les migrations ont été appliquées avec succès.");
        return self::SUCCESS;
    }
}
