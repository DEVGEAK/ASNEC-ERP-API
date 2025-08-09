<?php

namespace Asnec\Referentiels\database\seeders;

use Asnec\Referentiels\App\Models\CategoriePrestation;
use Asnec\Referentiels\App\Models\ContreIndication;
use Asnec\Referentiels\App\Models\IndicationTherapeutique;
use Illuminate\Database\Seeder;

class IndicationTherapeutiqueSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $category = [
            ['name' => 'indication therapeutique 1', 'slug' => 'indication-therapeutique-1'],
            ['name' => 'indication therapeutique 2', 'slug' => 'indication-therapeutique-2'],
            ['name' => 'indication therapeutique 3', 'slug' => 'indication-therapeutique-3'],
        ];

        foreach ($category as $cat) {
            IndicationTherapeutique::create($cat);
        }
    }
}
