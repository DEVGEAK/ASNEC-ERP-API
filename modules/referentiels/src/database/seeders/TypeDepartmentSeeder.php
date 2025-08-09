<?php

namespace Asnec\Referentiels\database\seeders;

use Asnec\Referentiels\App\Models\TypeDepartment;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class TypeDepartmentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $type_departments = [
            [
                'name' => 'Service',
                'description' => 'Service',
                'slug' => Str::slug('service'),
                'code_type_department_sys' => 'SRV',
            ],
            [
                'name' => 'Assureur',
                'description' => 'Assureur',
                'slug' => Str::slug('assureur'),
                'code_type_department_sys' => 'ASS',
            ],
            [
                'name' => 'Fournisseur',
                'description' => 'Fournisseur',
                'slug' => Str::slug('fournisseur'),
                'code_type_department_sys' => 'FRN',
            ],
            [
                'name' => 'Direction',
                'description' => 'Direction',
                'slug' => Str::slug('direction'),
                'code_type_department_sys' => 'DIR',
            ],
        ];

        foreach ($type_departments as $data) {
            TypeDepartment::create($data);
        }
    }
}
