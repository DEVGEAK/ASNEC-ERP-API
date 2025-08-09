<?php

namespace Asnec\Budgetaire\database\seeders;

use Illuminate\Database\Seeder;
use Asnec\Budgetaire\App\Models\Titre;

class TitreSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $titres = [
            ['code' => '1', 'titre' => 'FINANCEMENT PERMANENT'],
            ['code' => '2', 'titre' => 'ACTIF IMMOBILISE'],
            ['code' => '3', 'titre' => 'STOCKS ET EN-COURS'],
            ['code' => '4', 'titre' => 'CREANCES ET DETTES'],
            ['code' => '5', 'titre' => 'TRESORERIE'],
            ['code' => '6', 'titre' => 'COMPTES DE REGULARISATION'],
            ['code' => '7', 'titre' => 'COMPTES DE RESULTAT'],
            ['code' => '8', 'titre' => 'COMPTES SPECIAUX'],
        ];

        foreach ($titres as $titre) {
            Titre::create($titre);
        }
    }
}
