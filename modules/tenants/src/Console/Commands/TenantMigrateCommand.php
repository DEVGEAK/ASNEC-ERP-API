<?php

namespace Asnec\Tenants\Console\Commands;

use Asnec\Tenants\App\Models\Tenant;
use Asnec\Tenants\App\Services\TenantManager;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;

class TenantMigrateCommand extends Command
{
    protected $signature = 'tenant:migrate
                            {slug : Slug du tenant à migrer}
                            {--fresh : Supprime toutes les tables avant de migrer}
                            {--seed : Lance tous les seeders (DatabaseSeeder) après la migration}
                            {--setup-seed : Lance les seeders de setup + crée modules, permissions, rôles et utilisateur admin depuis la master DB}';

    protected $description = 'Exécute toutes les migrations sur la base de données d\'un tenant';

    public function handle(TenantManager $tenantManager): int
    {
        $slug   = $this->argument('slug');
        $tenant = Tenant::where('slug', $slug)->first();

        if (!$tenant) {
            $this->error("Tenant '{$slug}' introuvable dans la master DB.");
            return self::FAILURE;
        }

        $this->info("Migration du tenant '{$tenant->name}' (DB: {$tenant->db_name})...");

        $tenantManager->setTenant($tenant);

        try {
            if ($this->option('fresh')) {
                $this->warn("Mode --fresh : suppression de toutes les tables...");
                Artisan::call('migrate:fresh', ['--database' => 'tenant', '--force' => true]);
            } else {
                Artisan::call('migrate', ['--database' => 'tenant', '--force' => true]);
            }

            $this->info(Artisan::output());
            $this->info("Migrations appliquées avec succès.");

            if ($this->option('seed')) {
                $this->info("Exécution des seeders complets (DatabaseSeeder)...");
                try {
                    Artisan::call('db:seed', ['--database' => 'tenant', '--force' => true]);
                    $this->info(Artisan::output());
                } catch (\Exception $seedEx) {
                    $this->warn("Avertissement seeder : " . $seedEx->getMessage());
                }
            }

            if ($this->option('setup-seed')) {
                // Créer le client Passport personal access (nécessaire pour la connexion)
                $this->info("Création du client Passport personal access...");
                Artisan::call('passport:client', [
                    '--personal'       => true,
                    '--name'           => 'Personal Access Client',
                    '--no-interaction' => true,
                ]);

                $this->info("Exécution des seeders de setup...");
                try {
                    Artisan::call('db:seed', [
                        '--class'    => \Database\Seeders\TenantFreshSeeder::class,
                        '--database' => 'tenant',
                        '--force'    => true,
                    ]);
                    $this->info(Artisan::output());
                } catch (\Exception $seedEx) {
                    $this->warn("Avertissement seeder : " . $seedEx->getMessage());
                }
            }
        } catch (\Exception $e) {
            $this->error("Erreur lors de la migration : " . $e->getMessage());
            $tenantManager->switchToMaster();
            return self::FAILURE;
        }

        $tenantManager->switchToMaster();
        return self::SUCCESS;
    }
}
