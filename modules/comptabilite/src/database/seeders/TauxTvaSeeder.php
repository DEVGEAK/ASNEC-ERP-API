<?php

namespace Asnec\Comptabilite\Database\Seeders;

use Illuminate\Database\Seeder;
use Asnec\Comptabilite\App\Models\TauxTva;
use App\Models\Entreprise;
use Illuminate\Support\Str;

class TauxTvaSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Récupérer la première entreprise pour les tests
        $entreprise = Entreprise::first();

        if (!$entreprise) {
            $this->command->warn('Aucune entreprise trouvée. Veuillez créer une entreprise avant de seeder les taux de TVA.');
            return;
        }

        $taux = [
            [
                'identifiant' => 'TVA-' . strtoupper(Str::random(8)),
                'entreprise_id' => $entreprise->id,
                'code' => 'TVA_18',
                'libelle' => 'TVA Standard 18%',
                'taux_pourcentage' => 18.00,
                'type_tva' => 'standard',
                'date_debut_validite' => '2020-01-01',
                'date_fin_validite' => null,
                'par_defaut' => true,
                'actif' => true,
                'compte_tva_collectee' => '4431',
                'compte_tva_deductible' => '4452',
                'ordre_affichage' => 1,
                'description' => 'Taux de TVA standard applicable au Congo (18%)',
                'date_creation' => now(),
                'cree_par' => 1
            ],
            [
                'identifiant' => 'TVA-' . strtoupper(Str::random(8)),
                'entreprise_id' => $entreprise->id,
                'code' => 'TVA_EXONERE',
                'libelle' => 'TVA Exonérée',
                'taux_pourcentage' => 0.00,
                'type_tva' => 'exonere',
                'date_debut_validite' => '2020-01-01',
                'date_fin_validite' => null,
                'par_defaut' => false,
                'actif' => true,
                'compte_tva_collectee' => '4431',
                'compte_tva_deductible' => '4452',
                'ordre_affichage' => 2,
                'description' => 'Opérations exonérées de TVA (exports, médicaments essentiels, etc.)',
                'date_creation' => now(),
                'cree_par' => 1
            ],
            [
                'identifiant' => 'TVA-' . strtoupper(Str::random(8)),
                'entreprise_id' => $entreprise->id,
                'code' => 'TVA_HORS_CHAMP',
                'libelle' => 'Hors Champ TVA',
                'taux_pourcentage' => 0.00,
                'type_tva' => 'hors_champ',
                'date_debut_validite' => '2020-01-01',
                'date_fin_validite' => null,
                'par_defaut' => false,
                'actif' => true,
                'compte_tva_collectee' => null,
                'compte_tva_deductible' => null,
                'ordre_affichage' => 3,
                'description' => 'Opérations hors champ d\'application de la TVA',
                'date_creation' => now(),
                'cree_par' => 1
            ],
        ];

        foreach ($taux as $tauxData) {
            TauxTva::updateOrCreate(
                [
                    'entreprise_id' => $tauxData['entreprise_id'],
                    'code' => $tauxData['code']
                ],
                $tauxData
            );
        }
    }
}
