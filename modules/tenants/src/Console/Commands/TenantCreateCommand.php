<?php

namespace Asnec\Tenants\Console\Commands;

use Asnec\Tenants\App\Models\Tenant;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class TenantCreateCommand extends Command
{
    protected $signature = 'tenant:create
                            {name : Nom du tenant (ex: "Client A SARL")}
                            {slug : Identifiant unique URL (ex: clienta)}
                            {--host=127.0.0.1 : Hôte MySQL}
                            {--port=3306 : Port MySQL}
                            {--db= : Nom de la base de données (défaut: erp_tenant_{slug})}
                            {--user=root : Utilisateur MySQL}
                            {--password= : Mot de passe MySQL}
                            {--email= : Email de contact du tenant}';

    protected $description = 'Crée un tenant et sa base de données MySQL dédiée';

    public function handle(): int
    {
        $name     = $this->argument('name');
        $slug     = strtolower($this->argument('slug'));
        $dbName   = $this->option('db') ?: 'erp_tenant_' . $slug;
        $host     = $this->option('host');
        $port     = (int) $this->option('port');
        $user     = $this->option('user');
        $password = $this->option('password') ?? '';
        $email    = $this->option('email');

        if (Tenant::where('slug', $slug)->exists()) {
            $this->error("Un tenant avec le slug '{$slug}' existe déjà.");
            return self::FAILURE;
        }

        if (Tenant::where('db_name', $dbName)->exists()) {
            $this->error("Un tenant utilise déjà la base de données '{$dbName}'.");
            return self::FAILURE;
        }

        $this->info("Création du tenant '{$name}' (slug: {$slug})...");

        try {
            DB::connection('master')->statement(
                "CREATE DATABASE IF NOT EXISTS `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
            );
            $this->info("Base de données '{$dbName}' créée.");
        } catch (\Exception $e) {
            $this->error("Impossible de créer la base de données : " . $e->getMessage());
            return self::FAILURE;
        }

        $tenant = Tenant::create([
            'name'        => $name,
            'slug'        => $slug,
            'email'       => $email,
            'db_host'     => $host,
            'db_port'     => $port,
            'db_name'     => $dbName,
            'db_username' => $user,
            'db_password' => $password,
            'status'      => 'active',
        ]);

        $this->info("Tenant créé avec l'ID : {$tenant->id}");
        $this->line("  Nom  : {$tenant->name}");
        $this->line("  Slug : {$tenant->slug}");
        $this->line("  DB   : {$tenant->db_name}");

        return self::SUCCESS;
    }
}
