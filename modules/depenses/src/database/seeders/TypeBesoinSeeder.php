<?php

namespace Asnec\Depenses\database\seeders;

use Asnec\Referentiels\App\Models\TypeBesoin;
use Illuminate\Database\Seeder;

class TypeBesoinSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        TypeBesoin::create([
            "libelle" => "Equipement",
        ]);
        TypeBesoin::create([
            "libelle" => "Matériel",
        ]);
    }
}
