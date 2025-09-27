<?php

namespace Asnec\Referentiels\database\seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DepartmentPrestationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $departments = [
            ['department_id' => 1, 'prestation_id' => 1, 'is_active'=>true], // 1
        ];

        foreach ($departments as $data) {
            //DB::table('department_prestation')->insert($data);
        }
    }
}
