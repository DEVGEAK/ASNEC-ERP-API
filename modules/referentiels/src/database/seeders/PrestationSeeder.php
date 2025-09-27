<?php

namespace Asnec\Referentiels\database\seeders;

use Asnec\Referentiels\App\Models\Prestation;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class PrestationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $prestations = [
            // Consultations
            ['name' => 'Consultation Générale',
                'description' => 'Consultation pour tout type de patient.',
                'slug' => Str::slug('Consultation Générale'),
                'categorie_prestation_id' => 1, 'is_active' => true],
        ];

        foreach ($prestations as $prestation) {
            //Prestation::create($prestation);
        }
    }
}
