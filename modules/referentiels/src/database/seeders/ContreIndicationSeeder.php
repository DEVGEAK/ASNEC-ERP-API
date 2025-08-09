<?php

namespace Asnec\Referentiels\database\seeders;

use Asnec\Referentiels\App\Models\CategoriePrestation;
use Asnec\Referentiels\App\Models\ContreIndication;
use Illuminate\Database\Seeder;

class ContreIndicationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $category = [
            ['name' => 'Contre indication 1', 'slug' => 'contre-indication-1'],
            ['name' => 'Contre indication 2', 'slug' => 'contre-indication-2'],
            ['name' => 'Contre indication 3', 'slug' => 'contre-indication-3'],
        ];

        foreach ($category as $cat) {
            ContreIndication::create($cat);
        }
    }
}
