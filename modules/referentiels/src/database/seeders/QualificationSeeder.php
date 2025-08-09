<?php

namespace Asnec\Referentiels\database\seeders;

use Asnec\Referentiels\App\Models\Qualification;
use Illuminate\Database\Seeder;

class QualificationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $qualifications = [
            ['name' => 'Spécialiste en santé publique', 'description' => 'Santé publique'], // 1
            ['name' => 'Médecin', 'description' => 'Médecin'], // 2
            ['name' => 'Infirmier', 'description' => 'Infirmier'], // 3
            ['name' => 'Pharmacien', 'description' => 'Pharmacien'], // 4
            ['name' => 'Laborantin', 'description' => 'Laborantin'], // 5
        ];

        foreach ($qualifications as $data) {
            Qualification::create($data);
        }
    }
}
