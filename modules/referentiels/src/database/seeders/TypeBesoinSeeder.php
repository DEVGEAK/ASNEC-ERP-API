<?php

namespace Asnec\Referentiels\database\seeders;

use Asnec\Referentiels\App\Models\TypeBesoin;
use Illuminate\Database\Seeder;

class TypeBesoinSeeder extends Seeder
{
    public function run(): void
    {
        $fonctions = [
            ['libelle' => 'Equipement informatique'], // 1
            ['libelle' => 'Fourniture de bureau'], // 1
            ['libelle' => 'Produits pharmaceutiques'], // 1
            ['libelle' => 'Aliment pour restauration'], // 1
            ['libelle' => 'Oxygène'], // 1
        ];

        foreach ($fonctions as $data) {
            TypeBesoin::create($data);
        }
    }
}
