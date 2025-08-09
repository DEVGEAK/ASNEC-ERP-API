<?php

namespace Asnec\Budgetaire\database\seeders;

use Asnec\Budgetaire\App\Models\ClasseLigneBudgetaire;
use Illuminate\Database\Seeder;

class ClasseLigneBudgetSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $datas = [
            ['libelle' => 'Classe 6 - Charges'],
            ['libelle' => 'Classe 7 - Produits'],
        ];

        foreach ($datas as $data) {
            ClasseLigneBudgetaire::create($data);
        }
    }
}
