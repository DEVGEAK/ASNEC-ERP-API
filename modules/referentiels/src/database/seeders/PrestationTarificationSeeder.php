<?php

namespace Asnec\Referentiels\database\seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PrestationTarificationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $departments = [
            ['tarification_id' => 1, 'prestation_id' => 1], // 1
        ];

        foreach ($departments as $data) {
            DB::table('prestation_tarification')->insert($data);
        }
    }
}
