<?php

namespace Asnec\Budgetaire\database\seeders;

use Illuminate\Database\Seeder;
use Asnec\Budgetaire\App\Models\LigneBudgetaire;

class LigneBudgetaireSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $lignesBudgetaires = [
            // Dépenses (Classes 6)
            // Comptes 60 - Achats et variations de stocks
            ['code' => '6011', 'titre' => 'Médicaments et produits assimilés', 'paragraphe_id' => 1, 'visible_budgetaire' => true],
            ['code' => '6012', 'titre' => 'Réactifs', 'paragraphe_id' => 1, 'visible_budgetaire' => true],
            ['code' => '6013', 'titre' => 'Consommables de soins', 'paragraphe_id' => 1, 'visible_budgetaire' => true],
            ['code' => '6014', 'titre' => 'Consommables d\'imagerie médicale', 'paragraphe_id' => 1, 'visible_budgetaire' => true],
            ['code' => '6015', 'titre' => 'Consommables de laboratoire', 'paragraphe_id' => 1, 'visible_budgetaire' => true],
            ['code' => '6016', 'titre' => 'Gaz médicaux (oxygène, protoxyde d\'azote, etc.)', 'paragraphe_id' => 1, 'visible_budgetaire' => true],
            ['code' => '6017', 'titre' => 'Produits d\'hygiène', 'paragraphe_id' => 1, 'visible_budgetaire' => true],
            ['code' => '6018', 'titre' => 'Dépenses alimentaires et d\'intendance', 'paragraphe_id' => 1, 'visible_budgetaire' => true],
            ['code' => '6019', 'titre' => 'Autres dépenses hospitalo-médicales n.c.a.', 'paragraphe_id' => 1, 'visible_budgetaire' => true],
            ['code' => '6021', 'titre' => 'Habillement du personnel', 'paragraphe_id' => 1, 'visible_budgetaire' => true],
            ['code' => '6022', 'titre' => 'Produits lessiviels', 'paragraphe_id' => 1, 'visible_budgetaire' => true],
            ['code' => '6023', 'titre' => 'Fournitures et petits mobiliers de bureau', 'paragraphe_id' => 1, 'visible_budgetaire' => true],
            ['code' => '6024', 'titre' => 'Fournitures et petit matériel informatique', 'paragraphe_id' => 1, 'visible_budgetaire' => true],
            ['code' => '6025', 'titre' => 'Petit matériel de bureau', 'paragraphe_id' => 1, 'visible_budgetaire' => true],
            ['code' => '6029', 'titre' => 'Autres dépenses non hospitalo-médicales n.c.a.', 'paragraphe_id' => 1, 'visible_budgetaire' => true],
            ['code' => '6051', 'titre' => 'Eau', 'paragraphe_id' => 1, 'visible_budgetaire' => true],
            ['code' => '6052', 'titre' => 'Électricité', 'paragraphe_id' => 1, 'visible_budgetaire' => true],
            ['code' => '6053', 'titre' => 'Gaz et combustibles de cuisine', 'paragraphe_id' => 1, 'visible_budgetaire' => true],
            ['code' => '6054', 'titre' => 'Carburants et lubrifiants (essence, gas-oil, huiles)', 'paragraphe_id' => 1, 'visible_budgetaire' => true],

            // Comptes 61 - Transports
            ['code' => '6111', 'titre' => 'Frais de transport du personnel', 'paragraphe_id' => 2, 'visible_budgetaire' => true],
            ['code' => '6112', 'titre' => 'Frais de transport du personnel à l\'étranger', 'paragraphe_id' => 2, 'visible_budgetaire' => true],
            ['code' => '6113', 'titre' => 'Frais de transport des malades', 'paragraphe_id' => 2, 'visible_budgetaire' => true],
            ['code' => '6114', 'titre' => 'Frais de déplacements', 'paragraphe_id' => 2, 'visible_budgetaire' => true],
            ['code' => '6115', 'titre' => 'Frais de mission', 'paragraphe_id' => 2, 'visible_budgetaire' => true],
            ['code' => '6118', 'titre' => 'Frais de réception et frais d\'hôtel', 'paragraphe_id' => 2, 'visible_budgetaire' => true],
            ['code' => '6119', 'titre' => 'Location et frais de transport et déplacements', 'paragraphe_id' => 2, 'visible_budgetaire' => true],

            // Comptes 62 - Services extérieurs A
            ['code' => '6211', 'titre' => 'Frais postaux et télécommunication', 'paragraphe_id' => 3, 'visible_budgetaire' => true],
            ['code' => '6212', 'titre' => 'Frais de téléphone', 'paragraphe_id' => 3, 'visible_budgetaire' => true],
            ['code' => '6213', 'titre' => 'Frais d\'abonnement Internet', 'paragraphe_id' => 3, 'visible_budgetaire' => true],
            ['code' => '6214', 'titre' => 'Location d\'équipement et matériel', 'paragraphe_id' => 3, 'visible_budgetaire' => true],
            ['code' => '6215', 'titre' => 'Location de logiciel', 'paragraphe_id' => 3, 'visible_budgetaire' => true],
            ['code' => '6216', 'titre' => 'Location de bâtiment et charges', 'paragraphe_id' => 3, 'visible_budgetaire' => true],
            ['code' => '6217', 'titre' => 'Entretien des équipements', 'paragraphe_id' => 3, 'visible_budgetaire' => true],
            ['code' => '6218', 'titre' => 'Maintenance du matériel informatique', 'paragraphe_id' => 3, 'visible_budgetaire' => true],
            ['code' => '6219', 'titre' => 'Autres services extérieurs A', 'paragraphe_id' => 3, 'visible_budgetaire' => true],

            // Comptes 63 - Services extérieurs B
            ['code' => '6311', 'titre' => 'Frais d\'études et recherches', 'paragraphe_id' => 4, 'visible_budgetaire' => true],
            ['code' => '6312', 'titre' => 'Frais de formation du personnel', 'paragraphe_id' => 4, 'visible_budgetaire' => true],
            ['code' => '6313', 'titre' => 'Frais de recrutement du personnel', 'paragraphe_id' => 4, 'visible_budgetaire' => true],
            ['code' => '6314', 'titre' => 'Documentation et abonnements', 'paragraphe_id' => 4, 'visible_budgetaire' => true],
            ['code' => '6321', 'titre' => 'Rémunération des consultants', 'paragraphe_id' => 4, 'visible_budgetaire' => true],
            ['code' => '6322', 'titre' => 'Rémunération du personnel contractuel', 'paragraphe_id' => 4, 'visible_budgetaire' => true],
            ['code' => '6323', 'titre' => 'Rémunération des médecins-consultants étrangers', 'paragraphe_id' => 4, 'visible_budgetaire' => true],
            ['code' => '6324', 'titre' => 'Rémunération des autres personnels', 'paragraphe_id' => 4, 'visible_budgetaire' => true],
            ['code' => '6361', 'titre' => 'Publicité et communication', 'paragraphe_id' => 4, 'visible_budgetaire' => true],
            ['code' => '6371', 'titre' => 'Voyages et déplacements', 'paragraphe_id' => 4, 'visible_budgetaire' => true],
            ['code' => '6399', 'titre' => 'Autres charges externes', 'paragraphe_id' => 4, 'visible_budgetaire' => true],

            // Recettes (Classes 7)
            // Comptes 70 - Ventes
            ['code' => '7019', 'titre' => 'Autres ventes de biens n.c.a.', 'paragraphe_id' => 5, 'visible_budgetaire' => true],
            ['code' => '7021', 'titre' => 'Consultations de médecine générale', 'paragraphe_id' => 5, 'visible_budgetaire' => true],
            ['code' => '7022', 'titre' => 'Consultations de médecine spécialisée', 'paragraphe_id' => 5, 'visible_budgetaire' => true],
            ['code' => '7023', 'titre' => 'Produits d\'imagerie', 'paragraphe_id' => 5, 'visible_budgetaire' => true],
            ['code' => '7024', 'titre' => 'Produits d\'examens de laboratoire', 'paragraphe_id' => 5, 'visible_budgetaire' => true],
            ['code' => '7025', 'titre' => 'Soins en Hôpital du jour', 'paragraphe_id' => 5, 'visible_budgetaire' => true],
            ['code' => '7027', 'titre' => 'Hospitalisations', 'paragraphe_id' => 5, 'visible_budgetaire' => true],
            ['code' => '7028', 'titre' => 'Actes opératoires', 'paragraphe_id' => 5, 'visible_budgetaire' => true],
            ['code' => '7029', 'titre' => 'Autres ventes de services', 'paragraphe_id' => 5, 'visible_budgetaire' => true],

            // Comptes 73 - Subventions
            ['code' => '7311', 'titre' => 'Transferts courants reçus du budget de l\'État', 'paragraphe_id' => 6, 'visible_budgetaire' => true],

            // Comptes 75 - Produits divers
            ['code' => '7551', 'titre' => 'Divers produits exceptionnels', 'paragraphe_id' => 7, 'visible_budgetaire' => true],

            // Autres comptes (non visibles par défaut)
            ['code' => '10111', 'titre' => 'Capital souscrit - non appelé', 'paragraphe_id' => 8, 'visible_budgetaire' => false],
            ['code' => '10112', 'titre' => 'Capital souscrit - appelé, non versé', 'paragraphe_id' => 8, 'visible_budgetaire' => false],
            ['code' => '10113', 'titre' => 'Capital souscrit - appelé, versé', 'paragraphe_id' => 8, 'visible_budgetaire' => false],
            // ... Ajoutez ici les autres comptes non visibles
        ];

        foreach ($lignesBudgetaires as $ligneBudgetaire) {
            LigneBudgetaire::create($ligneBudgetaire);
        }
    }
}
