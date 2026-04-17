<?php

namespace Asnec\Referentiels\database\seeders;

use Illuminate\Database\Seeder;

class DatabaseReferentielSeeder extends Seeder
{
    public function run(): void
    {
        // Ces seeders ciblent les tables applicatives (bases tenant uniquement).
        // Sur la base master, on skip silencieusement.
        if (\Illuminate\Support\Facades\DB::connection()->getDatabaseName() === config('database.connections.master.database')) {
            return;
        }

        $this->call([
            ModuleSeeder::class,
            FonctionSeeder::class,
            ProfessionSeeder::class,
            QualificationSeeder::class,
            DepartementSeeder::class,
            PermissionSeeder::class,
            RoleSeeder::class,
            GroupSeeder::class,
            SetpModuleSeeder::class,
            TarificationSeeder::class,
            VersionTarificationSeeder::class,
            CategoriePrestationSeeder::class,
            PrestationSeeder::class,
            DepartmentPrestationSeeder::class,
        ]);
    }
}
