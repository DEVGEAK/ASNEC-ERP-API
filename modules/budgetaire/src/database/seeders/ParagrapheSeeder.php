<?php

namespace Asnec\Budgetaire\database\seeders;

use Illuminate\Database\Seeder;
use Asnec\Budgetaire\App\Models\Paragraphe;
use Asnec\Budgetaire\App\Models\Article;

class ParagrapheSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $paragraphes = [
            // Article 101: Capital
            ['code' => '1011', 'titre' => 'Capital souscrit - non appelé', 'article_id' => 1],
            ['code' => '1012', 'titre' => 'Capital souscrit - appelé, non versé', 'article_id' => 1],
            ['code' => '1013', 'titre' => 'Capital souscrit - appelé, versé', 'article_id' => 1],
            
            // Article 102: Primes liées au capital
            ['code' => '1021', 'titre' => 'Prime d\'émission', 'article_id' => 2],
            ['code' => '1022', 'titre' => 'Prime de fusion', 'article_id' => 2],
            ['code' => '1023', 'titre' => 'Prime d\'apport', 'article_id' => 2],
            
            // Article 103: Réserves
            ['code' => '1031', 'titre' => 'Réserve légale', 'article_id' => 3],
            ['code' => '1032', 'titre' => 'Réserves statutaires', 'article_id' => 3],
            ['code' => '1033', 'titre' => 'Réserves facultatives', 'article_id' => 3],
            
            // Article 201: Frais d'établissement
            ['code' => '2011', 'titre' => 'Frais de constitution', 'article_id' => 4],
            ['code' => '2012', 'titre' => 'Frais de premier établissement', 'article_id' => 4],
            ['code' => '2013', 'titre' => 'Frais d\'augmentation de capital', 'article_id' => 4],
            
            // Article 211: Terrains
            ['code' => '2111', 'titre' => 'Terrains nus', 'article_id' => 5],
            ['code' => '2112', 'titre' => 'Terrains aménagés', 'article_id' => 5],
            ['code' => '2113', 'titre' => 'Terrains bâtis', 'article_id' => 5],
            
            // Article 401: Fournisseurs
            ['code' => '4011', 'titre' => 'Fournisseurs - Achats de biens', 'article_id' => 7],
            ['code' => '4012', 'titre' => 'Fournisseurs - Achats de services', 'article_id' => 7],
            ['code' => '4013', 'titre' => 'Fournisseurs - Achats d\'immobilisations', 'article_id' => 7],
            
            // Article 411: Rémunérations du personnel
            ['code' => '4111', 'titre' => 'Salaires', 'article_id' => 8],
            ['code' => '4112', 'titre' => 'Indemnités', 'article_id' => 8],
            ['code' => '4113', 'titre' => 'Avantages en nature', 'article_id' => 8],
            
            // Article 431: Impôts sur les bénéfices
            ['code' => '4311', 'titre' => 'Impôt sur les sociétés', 'article_id' => 9],
            ['code' => '4312', 'titre' => 'Impôt sur le revenu', 'article_id' => 9],
            ['code' => '4313', 'titre' => 'Autres impôts sur les bénéfices', 'article_id' => 9],
            
            // Article 511: Banques
            ['code' => '5111', 'titre' => 'Banques - Comptes courants', 'article_id' => 10],
            ['code' => '5112', 'titre' => 'Banques - Crédits de trésorerie', 'article_id' => 10],
            ['code' => '5113', 'titre' => 'Banques - Crédits d\'investissement', 'article_id' => 10],
            
            // Article 531: Caisse
            ['code' => '5311', 'titre' => 'Caisse - Espèces', 'article_id' => 11],
            ['code' => '5312', 'titre' => 'Caisse - Chèques', 'article_id' => 11],
            ['code' => '5313', 'titre' => 'Caisse - Virements', 'article_id' => 11],
            
            // Article 701: Ventes de produits finis
            ['code' => '7011', 'titre' => 'Ventes de produits finis - Produits A', 'article_id' => 12],
            ['code' => '7012', 'titre' => 'Ventes de produits finis - Produits B', 'article_id' => 12],
            ['code' => '7013', 'titre' => 'Ventes de produits finis - Produits C', 'article_id' => 12],
            
            // Article 721: Production vendue de biens
            ['code' => '7211', 'titre' => 'Production vendue de biens - Produits A', 'article_id' => 13],
            ['code' => '7212', 'titre' => 'Production vendue de biens - Produits B', 'article_id' => 13],
            ['code' => '7213', 'titre' => 'Production vendue de biens - Produits C', 'article_id' => 13],
        ];

        foreach ($paragraphes as $paragraphe) {
            Paragraphe::create($paragraphe);
        }
    }
}
