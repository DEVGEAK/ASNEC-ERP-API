<?php

namespace Asnec\Comptabilite\Database\Seeders;

use Illuminate\Database\Seeder;
use Asnec\Comptabilite\App\Models\TaxeSpecifique;
use App\Models\Entreprise;
use Illuminate\Support\Str;

class TaxeSpecifiqueSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Récupérer la première entreprise pour les tests
        $entreprise = Entreprise::first();

        if (!$entreprise) {
            $this->command->warn('Aucune entreprise trouvée. Veuillez créer une entreprise avant de seeder les taxes spécifiques.');
            return;
        }

        $taxes = [
            [
                'identifiant' => 'TAX-' . strtoupper(Str::random(8)),
                'entreprise_id' => $entreprise->id,
                'code_taxe' => 'IS',
                'libelle' => 'Impôt sur les Sociétés (IS)',
                'type_taxe' => 'impot_societes',
                'taux_pourcentage' => 30.00,
                'montant_fixe' => null,
                'base_calcul' => 'resultat_net',
                'periodicite' => 'annuelle',
                'compte_comptable' => '891',
                'date_debut_validite' => '2020-01-01',
                'date_fin_validite' => null,
                'actif' => true,
                'description' => 'Impôt sur les sociétés au taux de 30% du résultat net comptable',
                'date_creation' => now(),
                'cree_par' => 1
            ],
            [
                'identifiant' => 'TAX-' . strtoupper(Str::random(8)),
                'entreprise_id' => $entreprise->id,
                'code_taxe' => 'TSA',
                'libelle' => 'Taxe Spéciale d\'Apprentissage',
                'type_taxe' => 'contribution_speciale',
                'taux_pourcentage' => 2.00,
                'montant_fixe' => null,
                'base_calcul' => 'chiffre_affaires',
                'periodicite' => 'annuelle',
                'compte_comptable' => '631',
                'date_debut_validite' => '2020-01-01',
                'date_fin_validite' => null,
                'actif' => true,
                'description' => 'Taxe spéciale d\'apprentissage calculée sur 2% du chiffre d\'affaires',
                'date_creation' => now(),
                'cree_par' => 1
            ],
            [
                'identifiant' => 'TAX-' . strtoupper(Str::random(8)),
                'entreprise_id' => $entreprise->id,
                'code_taxe' => 'PATENTE',
                'libelle' => 'Patente (Contribution des Patentes)',
                'type_taxe' => 'taxe_locale',
                'taux_pourcentage' => null,
                'montant_fixe' => 100000,
                'base_calcul' => 'autre',
                'periodicite' => 'annuelle',
                'compte_comptable' => '641',
                'date_debut_validite' => '2020-01-01',
                'date_fin_validite' => null,
                'actif' => true,
                'description' => 'Contribution des patentes - Montant variable selon l\'activité et la localisation',
                'date_creation' => now(),
                'cree_par' => 1
            ],
            [
                'identifiant' => 'TAX-' . strtoupper(Str::random(8)),
                'entreprise_id' => $entreprise->id,
                'code_taxe' => 'CFCE',
                'libelle' => 'Contribution au Fonds pour la Citoyenneté Economique',
                'type_taxe' => 'contribution_speciale',
                'taux_pourcentage' => 1.00,
                'montant_fixe' => null,
                'base_calcul' => 'chiffre_affaires',
                'periodicite' => 'trimestrielle',
                'compte_comptable' => '635',
                'date_debut_validite' => '2020-01-01',
                'date_fin_validite' => null,
                'actif' => true,
                'description' => 'Contribution au fonds pour la citoyenneté économique (1% du CA)',
                'date_creation' => now(),
                'cree_par' => 1
            ],
            [
                'identifiant' => 'TAX-' . strtoupper(Str::random(8)),
                'entreprise_id' => $entreprise->id,
                'code_taxe' => 'IRPP',
                'libelle' => 'Impôt sur le Revenu des Personnes Physiques',
                'type_taxe' => 'autre',
                'taux_pourcentage' => 40.00,
                'montant_fixe' => null,
                'base_calcul' => 'autre',
                'periodicite' => 'mensuelle',
                'compte_comptable' => '447',
                'date_debut_validite' => '2020-01-01',
                'date_fin_validite' => null,
                'actif' => true,
                'description' => 'Impôt sur le revenu des personnes physiques (retenue à la source sur salaires)',
                'date_creation' => now(),
                'cree_par' => 1
            ],
        ];

        foreach ($taxes as $taxeData) {
            TaxeSpecifique::updateOrCreate(
                [
                    'entreprise_id' => $taxeData['entreprise_id'],
                    'code_taxe' => $taxeData['code_taxe']
                ],
                $taxeData
            );
        }
    }
}
