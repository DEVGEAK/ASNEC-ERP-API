<?php

namespace Asnec\Referentiels\database\seeders;

use Asnec\Referentiels\App\Models\CategoriePrestation;
use Illuminate\Database\Seeder;

class CategoriePrestationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = [
            // Catégories principales
            ['name' => 'Consultation', 'slug' => 'consultation'],
            ['name' => 'Radiologie', 'slug' => 'radiologie'],
            ['name' => 'Laboratoire', 'slug' => 'laboratoire'],
            ['name' => 'Gynécologie', 'slug' => 'gynecologie'],
            ['name' => 'Pédiatrie', 'slug' => 'pediatrie'],
            ['name' => 'Soins intensifs', 'slug' => 'soins-intensifs'],
            ['name' => 'Pharmacie', 'slug' => 'pharmacie'],
            ['name' => 'Chirurgie', 'slug' => 'chirurgie'],
            ['name' => 'Urgences', 'slug' => 'urgences'],
            ['name' => 'Imagerie médicale', 'slug' => 'imagerie-medicale'],
            ['name' => 'Réhabilitation', 'slug' => 'rehabilitation'],
            ['name' => 'Vaccination', 'slug' => 'vaccination'],
            ['name' => 'Dialyse', 'slug' => 'dialyse'],
            ['name' => 'Maternité', 'slug' => 'maternite'],
            ['name' => 'Psychiatrie', 'slug' => 'psychiatrie'],

            // Catégories complémentaires
            ['name' => 'Oncologie', 'slug' => 'oncologie'],
            ['name' => 'Neurologie', 'slug' => 'neurologie'],
            ['name' => 'Orthopédie', 'slug' => 'orthopedie'],
            ['name' => 'Cardiologie', 'slug' => 'cardiologie'],
        ];

        foreach ($categories as $category) {
            CategoriePrestation::updateOrCreate(['slug' => $category['slug']], $category);
        }
    }
}
