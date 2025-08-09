<?php

namespace Asnec\Budgetaire\database\seeders;

use Illuminate\Database\Seeder;
use Asnec\Budgetaire\App\Models\Article;
use Asnec\Budgetaire\App\Models\Chapitre;

class ArticleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $articles = [
            // Chapitre 10: CAPITAUX PROPRES
            ['code' => '101', 'titre' => 'Capital', 'chapitre_id' => 1],
            ['code' => '102', 'titre' => 'Primes liées au capital', 'chapitre_id' => 1],
            ['code' => '103', 'titre' => 'Réserves', 'chapitre_id' => 1],
            ['code' => '104', 'titre' => 'Report à nouveau', 'chapitre_id' => 1],
            ['code' => '105', 'titre' => 'Résultat de l\'exercice', 'chapitre_id' => 1],
            
            // Chapitre 11: CAPITAUX PROPRES ASSIMILES
            ['code' => '111', 'titre' => 'Subventions d\'investissement', 'chapitre_id' => 2],
            ['code' => '112', 'titre' => 'Provisions réglementées', 'chapitre_id' => 2],
            
            // Chapitre 12: DETTES DE FINANCEMENT
            ['code' => '121', 'titre' => 'Emprunts obligataires', 'chapitre_id' => 3],
            ['code' => '122', 'titre' => 'Emprunts bancaires', 'chapitre_id' => 3],
            ['code' => '123', 'titre' => 'Autres emprunts', 'chapitre_id' => 3],
            
            // Chapitre 20: IMMOBILISATIONS INCORPORELLES
            ['code' => '201', 'titre' => 'Frais d\'établissement', 'chapitre_id' => 4],
            ['code' => '202', 'titre' => 'Frais de recherche et développement', 'chapitre_id' => 4],
            ['code' => '203', 'titre' => 'Concessions, brevets, licences, marques', 'chapitre_id' => 4],
            ['code' => '204', 'titre' => 'Fonds commercial', 'chapitre_id' => 4],
            ['code' => '205', 'titre' => 'Droit au bail', 'chapitre_id' => 4],
            
            // Chapitre 21: IMMOBILISATIONS CORPORELLES
            ['code' => '211', 'titre' => 'Terrains', 'chapitre_id' => 5],
            ['code' => '212', 'titre' => 'Constructions', 'chapitre_id' => 5],
            ['code' => '213', 'titre' => 'Installations techniques', 'chapitre_id' => 5],
            ['code' => '214', 'titre' => 'Matériel et outillage', 'chapitre_id' => 5],
            ['code' => '215', 'titre' => 'Matériel de transport', 'chapitre_id' => 5],
            ['code' => '216', 'titre' => 'Mobilier', 'chapitre_id' => 5],
            ['code' => '217', 'titre' => 'Matériel de bureau et informatique', 'chapitre_id' => 5],
            
            // Chapitre 22: IMMOBILISATIONS FINANCIERES
            ['code' => '221', 'titre' => 'Prêts', 'chapitre_id' => 6],
            ['code' => '222', 'titre' => 'Dépôts et cautionnements', 'chapitre_id' => 6],
            ['code' => '223', 'titre' => 'Autres créances financières', 'chapitre_id' => 6],
            ['code' => '224', 'titre' => 'Titres de participation', 'chapitre_id' => 6],
            ['code' => '225', 'titre' => 'Autres titres immobilisés', 'chapitre_id' => 6],
            
            // Chapitre 40: FOURNISSEURS ET COMPTES RATTACHES
            ['code' => '401', 'titre' => 'Fournisseurs', 'chapitre_id' => 7],
            ['code' => '402', 'titre' => 'Fournisseurs - Effets à payer', 'chapitre_id' => 7],
            ['code' => '403', 'titre' => 'Fournisseurs d\'immobilisations', 'chapitre_id' => 7],
            
            // Chapitre 41: PERSONNEL
            ['code' => '411', 'titre' => 'Rémunérations du personnel', 'chapitre_id' => 8],
            ['code' => '412', 'titre' => 'Sécurité sociale', 'chapitre_id' => 8],
            ['code' => '413', 'titre' => 'Autres organismes sociaux', 'chapitre_id' => 8],
            
            // Chapitre 43: ETAT ET AUTRES COLLECTIVITES PUBLIQUES
            ['code' => '431', 'titre' => 'Impôts sur les bénéfices', 'chapitre_id' => 9],
            ['code' => '432', 'titre' => 'Autres impôts', 'chapitre_id' => 9],
            ['code' => '433', 'titre' => 'Taxes sur le chiffre d\'affaires', 'chapitre_id' => 9],
            
            // Chapitre 51: BANQUES, ETABLISSEMENTS FINANCIERS ET ASSIMILES
            ['code' => '511', 'titre' => 'Banques', 'chapitre_id' => 10],
            ['code' => '512', 'titre' => 'Etablissements financiers', 'chapitre_id' => 10],
            ['code' => '513', 'titre' => 'Sociétés de bourse', 'chapitre_id' => 10],
            
            // Chapitre 53: CAISSE
            ['code' => '531', 'titre' => 'Caisse', 'chapitre_id' => 11],
            ['code' => '532', 'titre' => 'Banques, établissements financiers et assimilés', 'chapitre_id' => 11],
            
            // Chapitre 70: VENTES DE PRODUITS FINIS
            ['code' => '701', 'titre' => 'Ventes de produits finis', 'chapitre_id' => 12],
            ['code' => '702', 'titre' => 'Ventes de produits intermédiaires', 'chapitre_id' => 12],
            ['code' => '703', 'titre' => 'Ventes de produits résiduels', 'chapitre_id' => 12],
            
            // Chapitre 72: PRODUCTION VENDUE
            ['code' => '721', 'titre' => 'Production vendue de biens', 'chapitre_id' => 13],
            ['code' => '722', 'titre' => 'Production vendue de services', 'chapitre_id' => 13],
        ];

        foreach ($articles as $article) {
            Article::create($article);
        }
    }
}
