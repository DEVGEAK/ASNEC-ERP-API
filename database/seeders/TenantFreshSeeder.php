<?php

namespace Database\Seeders;

use Asnec\Referentiels\database\seeders\FonctionSeeder;
use Asnec\Referentiels\database\seeders\ProfessionSeeder;
use Asnec\Referentiels\database\seeders\QualificationSeeder;
use Asnec\Referentiels\database\seeders\TarificationSeeder;
use Asnec\Referentiels\database\seeders\VersionTarificationSeeder;
use Asnec\Referentiels\database\seeders\CategoriePrestationSeeder;
use Asnec\Referentiels\database\seeders\PrestationSeeder;
use Asnec\Referentiels\database\seeders\DepartmentPrestationSeeder;
use Asnec\Referentiels\database\seeders\ModuleSeeder;
use Asnec\Referentiels\database\seeders\PermissionSeeder;
use Asnec\Comptabilite\Database\Seeders\AccountAccountTypeSeeder;
use Asnec\Comptabilite\Database\Seeders\ModesReglementSeeder;
use Asnec\Comptabilite\Database\Seeders\DeviseSeeder;
use Asnec\Comptabilite\Database\Seeders\RegimeTvaSeeder;
use Asnec\Comptabilite\Database\Seeders\TauxTvaSeeder;
use Asnec\Comptabilite\Database\Seeders\PositionFiscaleSeeder;
use Asnec\Comptabilite\Database\Seeders\JournalComptableSeeder;
use Asnec\Comptabilite\Database\Seeders\ExerciceComptableSeeder;
use Asnec\Settings\Database\Seeders\EntrepriseSeeder;
use Asnec\SettingsErp\Database\Seeders\EmailConfigurationSeeder;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Seeder de remise à zéro propre.
 *
 * Seed dans l'ordre :
 *  1. Données de setup (entreprise, référentiels, comptabilité)
 *  2. Modules & permissions
 *  3. Rôles de base + sync permissions sur System
 *  4. Utilisateur admin lu depuis la master DB (email = username, password = 12345678, rôle System)
 */
class TenantFreshSeeder extends Seeder
{
    public function run(): void
    {
        if (DB::connection()->getDatabaseName() === config('database.connections.master.database')) {
            return;
        }

        // ─── 1. Données de setup ─────────────────────────────────────────────
        $this->call([
            // Entreprise en premier — les seeders suivants en dépendent
            EntrepriseSeeder::class,

            // Référentiels RH
            FonctionSeeder::class,
            ProfessionSeeder::class,
            QualificationSeeder::class,

            // Tarification & prestations
            TarificationSeeder::class,
            VersionTarificationSeeder::class,
            CategoriePrestationSeeder::class,
            PrestationSeeder::class,
            DepartmentPrestationSeeder::class,

            // Comptabilité — données de référence
            AccountAccountTypeSeeder::class,
            ModesReglementSeeder::class,
            DeviseSeeder::class,
            RegimeTvaSeeder::class,
            TauxTvaSeeder::class,
            PositionFiscaleSeeder::class,
            JournalComptableSeeder::class,
            ExerciceComptableSeeder::class,

            // Configuration email
            EmailConfigurationSeeder::class,

            // ─── 2. Modules & permissions ────────────────────────────────────
            ModuleSeeder::class,
            PermissionSeeder::class,
        ]);

        // ─── 3. Rôles de base ────────────────────────────────────────────────
        $rolesData = [
            ['name' => 'System',           'description' => 'Administrateur Système',    'code_role_sys' => 'SYS-ADM'],
            ['name' => 'Admin-Entreprise', 'description' => 'Administrateur Entreprise', 'code_role_sys' => 'ADM-ENT'],
            ['name' => 'Comptable',        'description' => 'Comptable',                 'code_role_sys' => 'CPT-RES'],
            ['name' => 'Commercial',       'description' => 'Responsable Commercial',    'code_role_sys' => 'COM-RES'],
        ];

        foreach ($rolesData as $roleData) {
            \Asnec\Referentiels\App\Models\Role::firstOrCreate(
                ['code_role_sys' => $roleData['code_role_sys']],
                $roleData
            );
        }

        $roleSystem = \Asnec\Referentiels\App\Models\Role::where('code_role_sys', 'SYS-ADM')->first();

        if ($roleSystem) {
            $allPermissions = \Asnec\Referentiels\App\Models\Permission::pluck('id');
            $roleSystem->permissions()->sync($allPermissions);
        }

        // ─── 4. Utilisateur admin depuis la master DB ─────────────────────
        $currentDbName = DB::connection()->getDatabaseName();
        $tenantInfo    = DB::connection('master')
            ->table('tenants')
            ->where('db_name', $currentDbName)
            ->first();

        if (!$tenantInfo || !$tenantInfo->email) {
            $this->command->warn('Tenant introuvable en master ou email manquant — utilisateur admin non créé.');
            return;
        }

        // Décomposer le name du tenant en prénom / nom
        $nameParts = explode(' ', trim($tenantInfo->name), 2);
        $prenom    = $nameParts[0] ?? $tenantInfo->name;
        $nom       = $nameParts[1] ?? $prenom;

        $personne = \App\Models\Personne::create([
            'nom'    => $nom,
            'prenom' => $prenom,
            'sexe'   => 'M',
        ]);

        $agent = \App\Models\Agent::create([
            'personne_id' => $personne->id,
        ]);

        $adminUser = \Asnec\Users\App\Models\User::create([
            'username' => $tenantInfo->email,
            'email'    => $tenantInfo->email,
            'password' => Hash::make('12345678'),
            'agent_id' => $agent->id,
            'status'   => 'active',
        ]);

        if ($roleSystem) {
            $adminUser->roles()->attach($roleSystem->id);
        }

        $this->command->info("Utilisateur admin créé : {$tenantInfo->email} (rôle System, password: 12345678)");
    }
}
