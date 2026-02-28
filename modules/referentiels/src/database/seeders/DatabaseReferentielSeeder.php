<?php

namespace Asnec\Referentiels\database\seeders;

use Illuminate\Database\Seeder;

class DatabaseReferentielSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            CategoryDepartmentSeeder::class,
            TypeDepartmentSeeder::class,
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
            PrestationTarificationSeeder::class,
        ]);
    }
}
