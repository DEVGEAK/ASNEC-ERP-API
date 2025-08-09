<?php

namespace Asnec\Referentiels\database\seeders;

use Asnec\Referentiels\App\Models\CategoriePrestation;
use Asnec\Referentiels\App\Models\Profession;
use Illuminate\Database\Seeder;

class ProfessionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $professions = [
            // Catégories principales
            ['name' => 'Informaticien', 'slug' => 'Informaticien'],
            ['name' => 'Infirmier', 'slug' => 'Infirmier'],
            ['name' => 'Médecin', 'slug' => 'Medecin'],
            ['name' => 'Pharmacien', 'slug' => 'Pharmacien'],
            ['name' => 'Sage-femme', 'slug' => 'Sage-femme'],
            ['name' => 'Technicien de laboratoire', 'slug' => 'Technicien-de-laboratoire'],
            ['name' => 'Agent de force publique', 'slug' => 'Agent-de-force-publique'],
        ];

        foreach ($professions as $category) {
            Profession::updateOrCreate(['slug' => $category['slug']], $category);
        }
    }
}
