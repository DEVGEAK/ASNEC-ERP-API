<?php

namespace Asnec\Referentiels\database\seeders;

use Asnec\Referentiels\App\Models\CategoriePrestation;
use Asnec\Referentiels\App\Models\ContreIndication;
use Asnec\Referentiels\App\Models\EffetSecondiare;
use Illuminate\Database\Seeder;

class EffetSecondaireSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $category = [
            ['name' => 'Effet secondaire 1', 'slug' => 'effet-secondaire-1'],
            ['name' => 'Effet secondaire 2', 'slug' => 'effet-secondaire-2'],
            ['name' => 'Effet secondaire 3', 'slug' => 'effet-secondaire-3'],
        ];

        foreach ($category as $cat) {
            EffetSecondiare::create($cat);
        }
    }
}
