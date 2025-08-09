<?php

namespace Asnec\Referentiels\database\seeders;

use Asnec\Referentiels\App\Models\SetpModule;
use Asnec\Referentiels\App\Models\StepModule;
use Asnec\Referentiels\App\Models\StepModuleDepartment;
use Illuminate\Database\Seeder;

class SetpModuleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $fonctions = [
            ['step' => 1, 'libelle'=> 'Approbation expression de besoin au DG', 'module_id'=>1], // 1
            ['step' => 2, 'libelle'=> 'Transmission aux services compétents Pharmacie et DLP', 'module_id'=>1], //2
            ['step' => 3, 'libelle'=> 'Transmission bon de commande au DEF', 'module_id'=>1], //2
            ['step' => 4, 'libelle'=> 'Transmission bon de commande et bon engagement au DCB', 'module_id'=>1], //2
            ['step' => 5, 'libelle'=> 'Transmission au DG pour signature', 'module_id'=>1], //2
            ['step' => 6, 'libelle'=> 'Transmission Mandat Agent Comptable', 'module_id'=>1], //2
            ['step' => 7, 'libelle'=> 'Transmission Mandat vers le service dépense', 'module_id'=>1], //2
            ['step' => 8, 'libelle'=> 'Transmission Mandat vers le service fonds et valeurs', 'module_id'=>1], //2
        ];

        $fonctions2 = [
            ['step_module_id' => 1, 'department_id'=>1], // 1
            ['step_module_id' => 2, 'department_id'=>4], // 1
            ['step_module_id' => 2, 'department_id'=>6], // 1
            ['step_module_id' => 3, 'department_id'=>2], // 1
            ['step_module_id' => 4, 'department_id'=>3], // 1
            ['step_module_id' => 5, 'department_id'=>1], // 1
            ['step_module_id' => 6, 'department_id'=>9], // 1
            ['step_module_id' => 7, 'department_id'=>12], // 1
            ['step_module_id' => 8, 'department_id'=>13], // 1
        ];

        foreach ($fonctions as $data) {
            StepModule::create($data);
        }

        foreach ($fonctions2 as $data) {
            StepModuleDepartment::create($data);
        }
    }
}
