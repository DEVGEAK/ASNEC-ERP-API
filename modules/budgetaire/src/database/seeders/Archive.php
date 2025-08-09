<?php

namespace Asnec\Budgetaire\database\seeders;

use Asnec\Budgetaire\App\Models\CategorieLigneBudgetaire;
use Asnec\Budgetaire\App\Models\LigneBudgetaire;
use Illuminate\Database\Seeder;

class LigneBudgetSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run()
    {
        // 60 - Achats consommés
        $cat60 = CategorieLigneBudgetaire::where('libelle', '60 - Achats consommés')->first();
        $lines60 = [
            ['code' => '6011', 'titre' => 'Médicaments et produits médicales', 'categorie_ligne_budget_id' => $cat60->id],
            ['code' => '6013', 'titre' => 'Consommables de soins médicales', 'categorie_ligne_budget_id' => $cat60->id],
            ['code' => '6014', 'titre' => 'Consommables d\'imagerie médicale', 'categorie_ligne_budget_id' => $cat60->id],
            ['code' => '6015', 'titre' => 'Consommables de laboratoire', 'categorie_ligne_budget_id' => $cat60->id],
            ['code' => '6016', 'titre' => 'Gaz médicaux (oxygène, protoxyde d\'azote etc.)', 'categorie_ligne_budget_id' => $cat60->id],
            ['code' => '6017', 'titre' => 'Produits d\'hygiène', 'categorie_ligne_budget_id' => $cat60->id],
            ['code' => '6018', 'titre' => 'Dépenses alimentaires et d\'hébergement', 'categorie_ligne_budget_id' => $cat60->id],
            ['code' => '6021', 'titre' => 'Hébergement du personnel', 'categorie_ligne_budget_id' => $cat60->id],
            ['code' => '6022', 'titre' => 'Produits lessiviels', 'categorie_ligne_budget_id' => $cat60->id],
            ['code' => '6023', 'titre' => 'Fournitures et petits mobiliers de l\'hôpital', 'categorie_ligne_budget_id' => $cat60->id],
            ['code' => '6024', 'titre' => 'Fournitures et petit matériel informatique', 'categorie_ligne_budget_id' => $cat60->id],
            ['code' => '6025', 'titre' => 'Petit matériel de bureau', 'categorie_ligne_budget_id' => $cat60->id],
            ['code' => '6051', 'titre' => 'Eau', 'categorie_ligne_budget_id' => $cat60->id],
            ['code' => '6062', 'titre' => 'Electricité', 'categorie_ligne_budget_id' => $cat60->id],
            ['code' => '6263', 'titre' => 'Gaz et combustibles de cuisine', 'categorie_ligne_budget_id' => $cat60->id],
            ['code' => '6094', 'titre' => 'Carburants et lubrifiants (essence, gaz-oil, huiles)', 'categorie_ligne_budget_id' => $cat60->id],
        ];

        // 61 - Services extérieurs
        $cat61 = CategorieLigneBudgetaire::where('libelle', '61 - Services extérieurs')->first();
        $lines61 = [
            ['code' => '6111', 'titre' => 'Frais de transport du personnel à l\'intérieur', 'categorie_ligne_budget_id' => $cat61->id],
            ['code' => '6112', 'titre' => 'Frais de transport du personnel à l\'extérieur', 'categorie_ligne_budget_id' => $cat61->id],
            ['code' => '6113', 'titre' => 'Frais de transport des biens', 'categorie_ligne_budget_id' => $cat61->id],
            ['code' => '6115', 'titre' => 'Frais de mission à l\'intérieur', 'categorie_ligne_budget_id' => $cat61->id],
            ['code' => '6116', 'titre' => 'Frais de mission à l\'extérieur', 'categorie_ligne_budget_id' => $cat61->id],
            ['code' => '6124', 'titre' => 'Location des bâtiments administratifs à usage technique', 'categorie_ligne_budget_id' => $cat61->id],
            ['code' => '6125', 'titre' => 'Location de matériel de transport, informatique et de mobilité', 'categorie_ligne_budget_id' => $cat61->id],
            ['code' => '6133', 'titre' => 'Téléphone et internet', 'categorie_ligne_budget_id' => $cat61->id],
            ['code' => '6173', 'titre' => 'Frais de communication et publicité', 'categorie_ligne_budget_id' => $cat61->id],
            ['code' => '6175', 'titre' => 'Fêtes et cérémonies publiques', 'categorie_ligne_budget_id' => $cat61->id],
            ['code' => '6176', 'titre' => 'Frais de réceptions officielles', 'categorie_ligne_budget_id' => $cat61->id],
            ['code' => '6181', 'titre' => 'Frais de séminaire et formation de courte durée', 'categorie_ligne_budget_id' => $cat61->id],
        ];

        // 62 - Autres services extérieurs
        $cat62 = CategorieLigneBudgetaire::where('libelle', '62 - Autres services extérieurs')->first();
        $lines62 = [
            ['code' => '6271', 'titre' => 'Divers remboursements de recettes', 'categorie_ligne_budget_id' => $cat62->id],
            ['code' => '6442', 'titre' => 'Transferts aux organismes nationaux', 'categorie_ligne_budget_id' => $cat62->id],
            ['code' => '6482', 'titre' => 'Allocations scolaires', 'categorie_ligne_budget_id' => $cat62->id],
        ];

        // 64 - Charges de personnel
        $cat64 = CategorieLigneBudgetaire::where('libelle', '64 - Charges de personnel')->first();
        $lines64 = [
            ['code' => '6611', 'titre' => 'Traitements et salaires du personnel contractuel', 'categorie_ligne_budget_id' => $cat64->id],
            ['code' => '6612', 'titre' => 'Traitements et salaires du personnel détaché', 'categorie_ligne_budget_id' => $cat64->id],
            ['code' => '6531', 'titre' => 'Primes accordées au personnel contractuel', 'categorie_ligne_budget_id' => $cat64->id],
            ['code' => '6534', 'titre' => 'Indemnités accordées au personnel contractuel', 'categorie_ligne_budget_id' => $cat64->id],
            ['code' => '6542', 'titre' => 'Cotisations sociales du personnel contractuel', 'categorie_ligne_budget_id' => $cat64->id],
            ['code' => '6622', 'titre' => 'Prestations sociales du personnel détaché', 'categorie_ligne_budget_id' => $cat64->id],
        ];

        // 65 - Autres charges de gestion courante
        $cat65 = CategorieLigneBudgetaire::where('libelle', '65 - Autres charges de gestion courante')->first();
        $lines65 = [
            ['code' => '6711', 'titre' => 'Agios, commissions', 'categorie_ligne_budget_id' => $cat65->id],
            ['code' => '6591', 'titre' => 'Diverses charges exceptionnelles', 'categorie_ligne_budget_id' => $cat65->id],
        ];

        // 70 - Ventes de biens et services produits
        $cat70 = CategorieLigneBudgetaire::where('libelle', '70 - Ventes de biens et services produits')->first();
        $lines70 = [
            ['code' => '7011', 'titre' => 'Ventes de médicaments et assimilés', 'categorie_ligne_budget_id' => $cat70->id],
            ['code' => '7021', 'titre' => 'Consultations de médecine générale', 'categorie_ligne_budget_id' => $cat70->id],
            ['code' => '7022', 'titre' => 'Consultations de médecine spécialisée', 'categorie_ligne_budget_id' => $cat70->id],
            ['code' => '7023', 'titre' => 'Produits d\'imagerie', 'categorie_ligne_budget_id' => $cat70->id],
            ['code' => '7024', 'titre' => 'Produits d\'examens de laboratoire', 'categorie_ligne_budget_id' => $cat70->id],
            ['code' => '7025', 'titre' => 'Soins en Hôpital du jour', 'categorie_ligne_budget_id' => $cat70->id],
            ['code' => '7027', 'titre' => 'Hospitalisations', 'categorie_ligne_budget_id' => $cat70->id],
            ['code' => '7028', 'titre' => 'Actes opératoires', 'categorie_ligne_budget_id' => $cat70->id],
            ['code' => '7029', 'titre' => 'Autres ventes de services', 'categorie_ligne_budget_id' => $cat70->id],
        ];

        // 71 - Subventions d'exploitation
        $cat71 = CategorieLigneBudgetaire::where('libelle', '71 - Subventions d\'exploitation')->first();
        $lines71 = [
            ['code' => '7311', 'titre' => 'Transferts courants reçus du budget de l\'Etat', 'categorie_ligne_budget_id' => $cat71->id],
        ];

        // 73 - Transferts de charges d'exploitation
        /*$cat73 = CategorieLigneBudgetaire::where('libelle', '73 - Transferts de charges d\'exploitation')->first();
        $lines73 = [
            ['code' => '7311', 'titre' => 'Transferts courants reçus du budget de l\'Etat', 'categorie_ligne_budget_id' => $cat73->id],
        ];*/

        // 75 - Autres produits de gestion courante
        $cat75 = CategorieLigneBudgetaire::where('libelle', '75 - Autres produits de gestion courante')->first();
        $lines75 = [
            ['code' => '7531', 'titre' => 'Divers produits exceptionnels', 'categorie_ligne_budget_id' => $cat75->id],
        ];

        $allLines = array_merge(
            $lines60, $lines61, $lines62, $lines64, $lines65,
            $lines70, $lines71, $lines75
        );

        foreach ($allLines as $line) {
            LigneBudgetaire::create($line);
        }
    }
}
