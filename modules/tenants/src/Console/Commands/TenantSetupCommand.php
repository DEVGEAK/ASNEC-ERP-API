<?php

namespace Asnec\Tenants\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;

class TenantSetupCommand extends Command
{
    protected $signature = 'tenant:setup
                            {slug : Slug du tenant (ex: clienta)}
                            {--name= : Nom du tenant (ex: "Client A SARL")}
                            {--host=127.0.0.1 : Hôte MySQL}
                            {--port=3306 : Port MySQL}
                            {--db= : Nom de la base de données}
                            {--user=root : Utilisateur MySQL}
                            {--password= : Mot de passe MySQL}
                            {--email= : Email de contact}
                            {--seed : Lance les seeders après la migration}';

    protected $description = 'Provisioning complet d\'un tenant : création DB + migrations + (optionnel) seeds';

    public function handle(): int
    {
        $slug = strtolower($this->argument('slug'));
        $name = $this->option('name') ?: $slug;

        $this->info("=== Provisioning du tenant '{$name}' ===");
        $this->newLine();

        $this->line("[1/2] Création du tenant et de la base de données...");
        $createParams = [
            'name'       => $name,
            'slug'       => $slug,
            '--host'     => $this->option('host'),
            '--port'     => $this->option('port'),
            '--user'     => $this->option('user'),
            '--password' => $this->option('password') ?? '',
        ];
        if ($this->option('db'))    $createParams['--db']    = $this->option('db');
        if ($this->option('email')) $createParams['--email'] = $this->option('email');

        $exitCode = Artisan::call('tenant:create', $createParams);
        $this->line(Artisan::output());

        if ($exitCode !== self::SUCCESS) {
            $this->error("Échec de la création du tenant.");
            return self::FAILURE;
        }

        $this->line("[2/2] Application des migrations...");
        $migrateParams = ['slug' => $slug];
        if ($this->option('seed')) $migrateParams['--seed'] = true;

        $exitCode = Artisan::call('tenant:migrate', $migrateParams);
        $this->line(Artisan::output());

        if ($exitCode !== self::SUCCESS) {
            $this->error("Échec des migrations.");
            return self::FAILURE;
        }

        $this->newLine();
        $this->info("=== Tenant '{$name}' provisionné avec succès ! ===");
        $this->line("Pour tester : ajoutez le header 'X-Tenant: {$slug}' à vos requêtes.");

        return self::SUCCESS;
    }
}
