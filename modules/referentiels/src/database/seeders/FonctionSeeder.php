<?php

namespace Asnec\Referentiels\database\seeders;

use Asnec\Referentiels\App\Models\Fonction;
use Illuminate\Database\Seeder;

class FonctionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $fonctions = [
            ['name' => 'Chef de service chirurgie', 'description' => 'Directeur technique'], // 1
            ['name' => 'Chef de service réanimation', 'description' => 'Directeur administratif'], // 2
            ['name' => 'Directeur financier', 'description' => 'Directeur financier'], // 3
            ['name' => 'Directeur général', 'description' => 'Directeur général'], // 4
            ['name' => 'Directeur administrative', 'description' => 'Directeur de la communication'], // 5
        ];

        foreach ($fonctions as $data) {
            Fonction::create($data);
        }
    }
}
