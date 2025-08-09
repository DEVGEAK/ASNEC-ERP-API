<?php

namespace Asnec\Referentiels\database\seeders;

use Asnec\Referentiels\App\Models\CategorieRessource;
use Illuminate\Database\Seeder;

class CategorieRessourceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = [
            ['name' => 'Ressources humaines', 'slug' => 'ressources-humaines'],
            ['name' => 'Ressources matérielles', 'slug' => 'ressources-materielles'],
            ['name' => 'Ressources financières', 'slug' => 'ressources-financieres'],
            ['name' => 'Ressources technologiques', 'slug' => 'ressources-technologiques'],
        ];

        foreach ($categories as $category) {
            CategorieRessource::updateOrCreate(['slug' => $category['slug']], $category);
        }
    }
}
