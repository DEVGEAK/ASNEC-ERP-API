<?php

namespace Database\Seeders;
use Asnec\Referentiels\database\seeders\CategoriePrestationSeeder;
use Asnec\Referentiels\database\seeders\CategorieRessourceSeeder;
use Asnec\Referentiels\database\seeders\CategoryDepartmentSeeder;
use Asnec\Referentiels\database\seeders\ContreIndicationSeeder;
use Asnec\Referentiels\database\seeders\DepartementSeeder;
use Asnec\Referentiels\database\seeders\DepartmentPrestationSeeder;
use Asnec\Referentiels\database\seeders\EffetSecondaireSeeder;
use Asnec\Referentiels\database\seeders\FonctionSeeder;
use Asnec\Referentiels\database\seeders\FormePharmaceutiqueSeeder;
use Asnec\Referentiels\database\seeders\GroupSeeder;
use Asnec\Referentiels\database\seeders\IndicationTherapeutiqueSeeder;
use Asnec\Referentiels\database\seeders\ModuleSeeder;
use Asnec\Referentiels\database\seeders\MotifReferenceSeeder;
use Asnec\Referentiels\database\seeders\MotifUrgenceSeeder;
use Asnec\Referentiels\database\seeders\PermissionSeeder;
use Asnec\Referentiels\database\seeders\PrestationSeeder;
use Asnec\Referentiels\database\seeders\PrestationTarificationSeeder;
use Asnec\Referentiels\database\seeders\ProfessionSeeder;
use Asnec\Referentiels\database\seeders\QualificationSeeder;
use Asnec\Referentiels\database\seeders\RessourceSeeder;
use Asnec\Referentiels\database\seeders\RoleSeeder;
use Asnec\Referentiels\database\seeders\SetpModuleSeeder;
use Asnec\Referentiels\database\seeders\TarificationSeeder;
use Asnec\Referentiels\database\seeders\TypeBesoinSeeder;
use Asnec\Referentiels\database\seeders\TypeDepartmentSeeder;
use Asnec\Referentiels\database\seeders\VersionTarificationSeeder;
use Asnec\Users\database\seeders\AgentDepartmentSeeder;
use Asnec\Users\database\seeders\AgentSeeder;
use Asnec\Users\database\seeders\FonctionAgentSeeder;
use Asnec\Users\database\seeders\QualificationAgentSeeder;
use Asnec\Users\database\seeders\RolePermissionSeeder;
use Asnec\Users\database\seeders\UserGroupSeeder;
use Asnec\Users\database\seeders\UserRoleSeeder;
use Asnec\Users\database\seeders\UserSeeder;
use Asnec\Comptabilite\Database\Seeders\AccountAccountTypeSeeder;
use Asnec\Comptabilite\Database\Seeders\PermissionFactureSeeder;
use Asnec\Comptabilite\Database\Seeders\ModesReglementSeeder;
use Asnec\SettingsErp\Database\Seeders\EmailConfigurationSeeder;
use Illuminate\Database\Seeder;
class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            //REFERENTIELS
            CategoryDepartmentSeeder::class,
            ModuleSeeder::class,
            FonctionSeeder::class,
            ProfessionSeeder::class,
            QualificationSeeder::class,
            TarificationSeeder::class,
            VersionTarificationSeeder::class,
            CategoriePrestationSeeder::class,
            PrestationSeeder::class,
            TypeDepartmentSeeder::class,
            CategoriePrestationSeeder::class,
            EffetSecondaireSeeder::class,
            FormePharmaceutiqueSeeder::class,
            IndicationTherapeutiqueSeeder::class,
            ContreIndicationSeeder::class,
            CategorieRessourceSeeder::class,
            RessourceSeeder::class,
            MotifReferenceSeeder::class,
            MotifUrgenceSeeder::class,


            DepartementSeeder::class,
            PermissionSeeder::class,
            RoleSeeder::class,
            TypeBesoinSeeder::class,
            GroupSeeder::class,
            SetpModuleSeeder::class,

            PersonneSeeder::class,
            AgentSeeder::class,
            UserSeeder::class,

            RolePermissionSeeder::class,
            AgentDepartmentSeeder::class,
            UserGroupSeeder::class,
            UserRoleSeeder::class,

            QualificationAgentSeeder::class,
            FonctionAgentSeeder::class,

            DepartmentPrestationSeeder::class,
            PrestationTarificationSeeder::class,

            // COMPTABILITE
            AccountAccountTypeSeeder::class,
            PermissionFactureSeeder::class,
            ModesReglementSeeder::class,

            // SETTINGS ERP
            EmailConfigurationSeeder::class,
        ]);
    }
}
