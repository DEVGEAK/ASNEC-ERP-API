<?php

namespace Asnec\Comptabilite\Database\Seeders;

use Illuminate\Database\Seeder;
use Asnec\Comptabilite\App\Models\PositionFiscale;
use Asnec\Comptabilite\App\Models\TauxTva;
use Asnec\Comptabilite\App\Models\Entreprise;
use Illuminate\Support\Str;

class PositionFiscaleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Récupérer la première entreprise pour les tests
        $entreprise = Entreprise::first();

        if (!$entreprise) {
            $this->command->warn('Aucune entreprise trouvée. Veuillez créer une entreprise avant de seeder les positions fiscales.');
            return;
        }

        // Récupérer le taux standard pour la position nationale
        $tauxStandard = TauxTva::where('entreprise_id', $entreprise->id)
            ->where('code', 'TVA_18')
            ->first();

        // Récupérer le taux exonéré pour les exports
        $tauxExonere = TauxTva::where('entreprise_id', $entreprise->id)
            ->where('code', 'TVA_EXONERE')
            ->first();

        $positions = [
            [
                'identifiant' => 'POS-' . strtoupper(Str::random(8)),
                'entreprise_id' => $entreprise->id,
                'code' => 'NAT',
                'libelle' => 'Vente Nationale',
                'type_position' => 'nationale',
                'taux_tva_defaut_id' => $tauxStandard?->id,
                'pays_concernes' => ['CG'],
                'regle_calcul_tva' => 'Application du taux standard de TVA (18%)',
                'actif' => true,
                'description' => 'Position fiscale pour les ventes réalisées sur le territoire congolais',
                'date_creation' => now(),
                'cree_par' => 1
            ],
            [
                'identifiant' => 'POS-' . strtoupper(Str::random(8)),
                'entreprise_id' => $entreprise->id,
                'code' => 'EXP',
                'libelle' => 'Export Hors CEMAC',
                'type_position' => 'export',
                'taux_tva_defaut_id' => $tauxExonere?->id,
                'pays_concernes' => [],
                'regle_calcul_tva' => 'Exonération de TVA à l\'export (taux 0%)',
                'actif' => true,
                'description' => 'Position fiscale pour les exportations hors zone CEMAC - Exonérées de TVA',
                'date_creation' => now(),
                'cree_par' => 1
            ],
            [
                'identifiant' => 'POS-' . strtoupper(Str::random(8)),
                'entreprise_id' => $entreprise->id,
                'code' => 'CEMAC',
                'libelle' => 'Opérations Intracommunautaires CEMAC',
                'type_position' => 'cemac',
                'taux_tva_defaut_id' => $tauxExonere?->id,
                'pays_concernes' => ['CM', 'CF', 'TD', 'GQ', 'GA'], // Cameroun, Centrafrique, Tchad, Guinée Équatoriale, Gabon
                'regle_calcul_tva' => 'Opérations intracommunautaires CEMAC - Régime spécifique',
                'actif' => true,
                'description' => 'Position fiscale pour les opérations avec les pays de la zone CEMAC',
                'date_creation' => now(),
                'cree_par' => 1
            ],
            [
                'identifiant' => 'POS-' . strtoupper(Str::random(8)),
                'entreprise_id' => $entreprise->id,
                'code' => 'IMP',
                'libelle' => 'Import',
                'type_position' => 'import',
                'taux_tva_defaut_id' => $tauxStandard?->id,
                'pays_concernes' => [],
                'regle_calcul_tva' => 'Application de la TVA à l\'importation (18%)',
                'actif' => true,
                'description' => 'Position fiscale pour les importations - TVA collectée en douane',
                'date_creation' => now(),
                'cree_par' => 1
            ],
        ];

        foreach ($positions as $positionData) {
            PositionFiscale::updateOrCreate(
                [
                    'entreprise_id' => $positionData['entreprise_id'],
                    'code' => $positionData['code']
                ],
                $positionData
            );
        }
    }
}
