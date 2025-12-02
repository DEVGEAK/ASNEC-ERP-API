<?php

namespace Asnec\Comptabilite\Database\Seeders;

use Asnec\Comptabilite\App\Models\PlanComptable;
use Illuminate\Database\Seeder;

class PlanComptableSeeder extends Seeder
{
    public function run(): void
    {
        // Créer des comptes parents (niveau 0)
        $comptesParents = [
            [
                'code_plan_comptable' => '100000',
                'libelle' => 'Comptes de capitaux',
                'code' => '10',
                'niveau' => 0,
            ],
            [
                'code_plan_comptable' => '200000',
                'libelle' => 'Comptes d\'immobilisations',
                'code' => '20',
                'niveau' => 0,
            ],
            [
                'code_plan_comptable' => '300000',
                'libelle' => 'Comptes de stocks et en-cours',
                'code' => '30',
                'niveau' => 0,
            ],
            [
                'code_plan_comptable' => '400000',
                'libelle' => 'Comptes de tiers',
                'code' => '40',
                'niveau' => 0,
            ],
            [
                'code_plan_comptable' => '500000',
                'libelle' => 'Comptes financiers',
                'code' => '50',
                'niveau' => 0,
            ],
            [
                'code_plan_comptable' => '600000',
                'libelle' => 'Comptes de charges',
                'code' => '60',
                'niveau' => 0,
            ],
            [
                'code_plan_comptable' => '700000',
                'libelle' => 'Comptes de produits',
                'code' => '70',
                'niveau' => 0,
            ],
        ];

        foreach ($comptesParents as $compte) {
            PlanComptable::create(array_merge($compte, [
                'created_by' => 1,
            ]));
        }

        // Créer des sous-comptes (niveau 1)
        $comptesEnfants = [
            [
                'code_plan_comptable' => '101000',
                'libelle' => 'Capital social',
                'code' => '101',
                'niveau' => 1,
                'parent_id' => PlanComptable::where('code', '10')->first()->id,
            ],
            [
                'code_plan_comptable' => '102000',
                'libelle' => 'Primes liées au capital social',
                'code' => '102',
                'niveau' => 1,
                'parent_id' => PlanComptable::where('code', '10')->first()->id,
            ],
            [
                'code_plan_comptable' => '201000',
                'libelle' => 'Constructions',
                'code' => '201',
                'niveau' => 1,
                'parent_id' => PlanComptable::where('code', '20')->first()->id,
            ],
            [
                'code_plan_comptable' => '202000',
                'libelle' => 'Installations techniques',
                'code' => '202',
                'niveau' => 1,
                'parent_id' => PlanComptable::where('code', '20')->first()->id,
            ],
        ];

        foreach ($comptesEnfants as $compte) {
            PlanComptable::create(array_merge($compte, [
                'created_by' => 1,
            ]));
        }
    }
}

