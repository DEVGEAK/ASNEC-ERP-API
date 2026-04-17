<?php

namespace App\Console\Commands;

use Asnec\Tenants\App\Models\Tenant;
use Asnec\Tenants\App\Services\TenantManager;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;

/**
 * Lance un seeder sur une ou plusieurs bases tenant.
 *
 * Exemples :
 *   php artisan tenant:seed --tenant=mtn-sarl
 *   php artisan tenant:seed --tenant=mtn-sarl,mabiala-mbtp
 *   php artisan tenant:seed --all
 *   php artisan tenant:seed --all --seeder=DatabaseReferentielSeeder
 *   php artisan tenant:seed --tenant=mtn-sarl --seeder="Asnec\Referentiels\database\seeders\DatabaseReferentielSeeder"
 */
class TenantSeedCommand extends Command
{
    protected $signature = 'tenant:seed
                            {--tenant= : Slug(s) du/des tenant(s), séparés par des virgules}
                            {--all    : Exécuter sur tous les tenants actifs}
                            {--seeder= : Classe seeder à exécuter (défaut : DatabaseSeeder)}
                            {--force  : Passer --force au seeder}';

    protected $description = 'Lance un seeder sur une ou plusieurs bases tenant';

    public function handle(TenantManager $tenantManager): int
    {
        $tenants = $this->resolveTenants();

        if ($tenants->isEmpty()) {
            $this->error('Aucun tenant trouvé. Utilisez --tenant=slug ou --all.');
            return self::FAILURE;
        }

        $seederClass = $this->option('seeder') ?? 'Database\\Seeders\\DatabaseSeeder';
        $force       = $this->option('force');

        $this->info("Seeder : <comment>{$seederClass}</comment>");
        $this->info("Tenant(s) : <comment>{$tenants->pluck('slug')->join(', ')}</comment>");
        $this->newLine();

        $success = 0;
        $failed  = 0;

        foreach ($tenants as $tenant) {
            $this->line("  <info>▶</info>  [{$tenant->slug}] {$tenant->name}");

            try {
                // Basculer la connexion par défaut vers la base du tenant
                $tenantManager->setTenant($tenant);

                $args = ['--class' => $seederClass];
                if ($force) {
                    $args['--force'] = true;
                }

                Artisan::call('db:seed', $args, $this->output);

                $this->line("  <info>✓</info>  [{$tenant->slug}] terminé");
                $success++;
            } catch (\Throwable $e) {
                $this->line("  <error>✗</error>  [{$tenant->slug}] ERREUR : " . $e->getMessage());
                $failed++;
            } finally {
                // Toujours revenir sur master après chaque tenant
                $tenantManager->switchToMaster();
            }

            $this->newLine();
        }

        $this->info("Résultat : {$success} succès, {$failed} erreur(s).");

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }

    private function resolveTenants()
    {
        if ($this->option('all')) {
            return Tenant::where('status', 'active')->get();
        }

        $slugs = $this->option('tenant');

        if (!$slugs) {
            return collect();
        }

        $slugList = array_map('trim', explode(',', $slugs));

        $tenants = Tenant::whereIn('slug', $slugList)->get();

        // Avertir si un slug n'a pas été trouvé
        foreach ($slugList as $slug) {
            if (!$tenants->firstWhere('slug', $slug)) {
                $this->warn("Tenant introuvable ou inactif : {$slug}");
            }
        }

        return $tenants;
    }
}
