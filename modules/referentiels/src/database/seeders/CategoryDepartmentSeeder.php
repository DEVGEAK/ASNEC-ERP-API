<?php

namespace Asnec\Referentiels\database\seeders;

use Asnec\Referentiels\App\Models\CategoryDepartment;
use Illuminate\Database\Seeder;

class CategoryDepartmentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $category = [
            ['name' => 'Direction', 'description' => 'Direction'],
            ['name' => 'Service', 'description' => 'Service'],
            ['name' => 'Division', 'description' => 'Division'],
            ['name' => 'Cellule', 'description' => 'Cellule'],
            ['name' => 'Bureau', 'description' => 'Bureau'],
            ['name' => 'Département', 'description' => 'Département'],
        ];

        foreach ($category as $cat) {
            CategoryDepartment::create($cat);
        }
    }
}
