<?php

namespace Asnec\Comptabilite\Database\Seeders;

use Illuminate\Database\Seeder;
use Asnec\Comptabilite\App\Models\RegimeTva;
use Illuminate\Support\Str;

class RegimeTvaSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $regimes = [
            [
                'identifiant' => 'REG-' . strtoupper(Str::random(8)),
                'code_regime' => 'REEL',
                'libelle' => 'Régime du Réel',
                'periodicite_declaration' => 'mensuelle',
                'seuil_ca_minimum' => 50000000, // 50M FCFA
                'seuil_ca_maximum' => null,
                'actif' => true,
                'description' => 'Régime applicable aux entreprises réalisant un chiffre d\'affaires supérieur à 50M FCFA. Déclaration mensuelle obligatoire.'
            ],
            [
                'identifiant' => 'REG-' . strtoupper(Str::random(8)),
                'code_regime' => 'SIMPLIFIE',
                'libelle' => 'Régime Simplifié',
                'periodicite_declaration' => 'trimestrielle',
                'seuil_ca_minimum' => 10000000, // 10M FCFA
                'seuil_ca_maximum' => 50000000, // 50M FCFA
                'actif' => true,
                'description' => 'Régime applicable aux entreprises réalisant un chiffre d\'affaires entre 10M et 50M FCFA. Déclaration trimestrielle.'
            ],
            [
                'identifiant' => 'REG-' . strtoupper(Str::random(8)),
                'code_regime' => 'FRANCHISE',
                'libelle' => 'Franchise en Base de TVA',
                'periodicite_declaration' => 'annuelle',
                'seuil_ca_minimum' => 0,
                'seuil_ca_maximum' => 10000000, // 10M FCFA
                'actif' => true,
                'description' => 'Régime de franchise pour les petites entreprises dont le CA est inférieur à 10M FCFA. Pas de collecte ni de déduction de TVA.'
            ],
        ];

        foreach ($regimes as $regime) {
            RegimeTva::updateOrCreate(
                ['code_regime' => $regime['code_regime']],
                $regime
            );
        }
    }
}
