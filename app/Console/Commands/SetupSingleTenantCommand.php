<?php

namespace App\Console\Commands;

use Asnec\Referentiels\App\Models\Permission;
use Asnec\Referentiels\App\Models\Role;
use Asnec\Users\App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class SetupSingleTenantCommand extends Command
{
    protected $signature = 'setup:single-tenant
                            {--fresh : Drop toutes les tables avant de migrer}
                            {--seed : Lancer les seeders de référence après migration}';

    protected $description = 'Initialise une base unique pour le mode single-tenant (migrations + Passport + admin + seeders)';

    public function handle(): int
    {
        if (config('tenants.mode') !== 'single') {
            $this->error('TENANT_MODE doit être "single" dans .env pour utiliser cette commande.');
            return self::FAILURE;
        }

        $dbName = config('database.connections.master.database');
        $this->info("=== Setup Single-Tenant sur la base : {$dbName} ===");
        $this->newLine();

        // 1. Migrations
        $this->line('[1/4] Migrations...');
        $migrateCmd = $this->option('fresh') ? 'migrate:fresh' : 'migrate';
        Artisan::call($migrateCmd, ['--force' => true]);
        $this->line(Artisan::output());
        $this->info('Migrations OK.');

        // 2. Passport
        $this->line('[2/4] Installation Passport...');
        if (!Schema::hasTable('oauth_clients') || DB::table('oauth_clients')->count() === 0) {
            Artisan::call('passport:install', ['--force' => true]);
            $this->line(Artisan::output());
        } else {
            $this->line('Passport déjà installé, skip.');
        }
        $this->info('Passport OK.');

        // 3. Seeders de référence
        $this->line('[3/4] Seeders de référence...');
        $this->seedReferenceData();
        $this->info('Seeders OK.');

        // 4. Utilisateur admin
        $this->line('[4/4] Utilisateur admin...');
        $this->createAdminUser();

        $this->newLine();
        $this->info('=== Setup Single-Tenant terminé ! ===');

        return self::SUCCESS;
    }

    private function seedReferenceData(): void
    {
        // Seeders issus de TenantFreshSeeder — données de référence
        $seeders = [
            \Asnec\Settings\Database\Seeders\EntrepriseSeeder::class,
            \Asnec\Referentiels\database\seeders\FonctionSeeder::class,
            \Asnec\Referentiels\database\seeders\ProfessionSeeder::class,
            \Asnec\Referentiels\database\seeders\QualificationSeeder::class,
            \Asnec\Referentiels\database\seeders\TarificationSeeder::class,
            \Asnec\Referentiels\database\seeders\VersionTarificationSeeder::class,
            \Asnec\Referentiels\database\seeders\CategoriePrestationSeeder::class,
            \Asnec\Referentiels\database\seeders\PrestationSeeder::class,
            \Asnec\Referentiels\database\seeders\DepartmentPrestationSeeder::class,
            \Asnec\Comptabilite\Database\Seeders\AccountAccountTypeSeeder::class,
            \Asnec\Comptabilite\Database\Seeders\ModesReglementSeeder::class,
            \Asnec\Comptabilite\Database\Seeders\DeviseSeeder::class,
            \Asnec\Comptabilite\Database\Seeders\RegimeTvaSeeder::class,
            \Asnec\Comptabilite\Database\Seeders\TauxTvaSeeder::class,
            \Asnec\Comptabilite\Database\Seeders\PositionFiscaleSeeder::class,
            \Asnec\Comptabilite\Database\Seeders\JournalComptableSeeder::class,
            \Asnec\Comptabilite\Database\Seeders\ExerciceComptableSeeder::class,
            \Asnec\SettingsErp\Database\Seeders\EmailConfigurationSeeder::class,
            \Asnec\Referentiels\database\seeders\ModuleSeeder::class,
            \Asnec\Referentiels\database\seeders\PermissionSeeder::class,
        ];

        foreach ($seeders as $seeder) {
            try {
                Artisan::call('db:seed', [
                    '--class' => $seeder,
                    '--force' => true,
                ]);
            } catch (\Throwable $e) {
                $this->warn("  Seeder " . class_basename($seeder) . " : " . $e->getMessage());
            }
        }

        // Rôles de base
        $rolesData = [
            ['name' => 'System',           'description' => 'Administrateur Système',    'code_role_sys' => 'SYS-ADM'],
            ['name' => 'Admin-Entreprise', 'description' => 'Administrateur Entreprise', 'code_role_sys' => 'ADM-ENT'],
            ['name' => 'Comptable',        'description' => 'Comptable',                 'code_role_sys' => 'CPT-RES'],
            ['name' => 'Commercial',       'description' => 'Responsable Commercial',    'code_role_sys' => 'COM-RES'],
        ];

        foreach ($rolesData as $roleData) {
            Role::firstOrCreate(
                ['code_role_sys' => $roleData['code_role_sys']],
                $roleData
            );
        }

        // Attribuer toutes les permissions au rôle System
        $roleSystem = Role::where('code_role_sys', 'SYS-ADM')->first();
        if ($roleSystem) {
            $allPermissions = Permission::pluck('id');
            $roleSystem->permissions()->sync($allPermissions);
        }
    }

    private function createAdminUser(): void
    {
        $existingAdmin = User::where('username', 'admin@erp.local')->first();
        if ($existingAdmin) {
            $this->line('  Utilisateur admin déjà existant, skip.');
            return;
        }

        $email = $this->ask('Email de l\'admin', 'admin@erp.local');
        $password = $this->secret('Mot de passe admin (défaut: 12345678)') ?: '12345678';

        $personne = \App\Models\Personne::create([
            'nom'    => 'Admin',
            'prenom' => 'System',
            'sexe'   => 'M',
        ]);

        $agent = \App\Models\Agent::create([
            'personne_id' => $personne->id,
        ]);

        $adminUser = User::create([
            'username' => $email,
            'email'    => $email,
            'password' => Hash::make($password),
            'agent_id' => $agent->id,
            'status'   => 'active',
        ]);

        $roleSystem = Role::where('code_role_sys', 'SYS-ADM')->first();
        if ($roleSystem) {
            $adminUser->roles()->attach($roleSystem->id);
        }

        $this->info("  Admin créé : {$email} (rôle System)");
    }
}
