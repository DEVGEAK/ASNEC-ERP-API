<?php

namespace Asnec\Referentiels\database\seeders;

use Asnec\Referentiels\App\Models\CategoriePrestation;
use Asnec\Referentiels\App\Models\ContreIndication;
use Asnec\Referentiels\App\Models\EffetSecondiare;
use Asnec\Referentiels\App\Models\FormePharmaceutique;
use Illuminate\Database\Seeder;

class FormePharmaceutiqueSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $category = [
            ['name' => 'Forme pharmaceutique 1', 'slug' => 'forme-pharmaceutique-1'],
            ['name' => 'Forme pharmaceutique 2', 'slug' => 'forme-pharmaceutique-2'],
            ['name' => 'Forme pharmaceutique 3', 'slug' => 'forme-pharmaceutique-3'],
        ];

        foreach ($category as $cat) {
            FormePharmaceutique::create($cat);
        }
    }
}
