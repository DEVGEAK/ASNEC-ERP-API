<?php

namespace Asnec\Tenants\Console\Commands;

use Asnec\Tenants\App\Models\Tenant;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TenantCreateCommand extends Command
{
    protected $signature = 'tenant:create
                            {name : Nom du tenant (ex: "Client A SARL")}
                            {slug : Identifiant unique URL (ex: clienta)}
                            {--host=127.0.0.1 : Hôte MySQL}
                            {--port=3306 : Port MySQL}
                            {--db= : Nom de la base de données (défaut: erp_tenant_{slug})}
                            {--email= : Email de contact du tenant}';

    protected $description = 'Crée un tenant et sa base de données MySQL dédiée';

    public function handle(): int
    {
        $name     = $this->argument('name');
        $slug     = strtolower($this->argument('slug'));
        $dbName   = $this->option('db') ?: config('tenants.db.db_prefix') . $slug;
        $host     = $this->option('host');
        $port     = (int) $this->option('port');
        $email    = $this->option('email');

        // Credentials dédiés — générés automatiquement
        $user     = config('tenants.db.user_prefix') . $slug;
        $password = Str::random(32);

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

            DB::connection('master')->statement(
                "CREATE USER IF NOT EXISTS '{$user}'@'{$host}' IDENTIFIED BY '{$password}'"
            );
            DB::connection('master')->statement(
                "GRANT ALL PRIVILEGES ON `{$dbName}`.* TO '{$user}'@'{$host}'"
            );
            DB::connection('master')->statement('FLUSH PRIVILEGES');
            $this->info("Utilisateur MySQL '{$user}' créé avec droits sur '{$dbName}'.");
        } catch (\Exception $e) {
            $this->error("Impossible de créer la base de données ou l'utilisateur : " . $e->getMessage());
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
        $this->line("  Nom      : {$tenant->name}");
        $this->line("  Slug     : {$tenant->slug}");
        $this->line("  DB       : {$tenant->db_name}");
        $this->line("  DB User  : {$user}");
        $this->line("  DB Pass  : {$password}");
        $this->warn("  Le mot de passe est affiché une seule fois. Utilisez 'tenant:credentials {$slug}' pour le retrouver.");

        return self::SUCCESS;
    }
}
