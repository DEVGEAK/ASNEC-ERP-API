<?php

namespace Asnec\Budgetaire\database\seeders;

use Illuminate\Database\Seeder;
use Asnec\Budgetaire\App\Models\Chapitre;
use Asnec\Budgetaire\App\Models\Titre;

class ChapitreSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $chapitres = [
            // Titre 1: FINANCEMENT PERMANENT
            ['code' => '10', 'titre' => 'CAPITAUX PROPRES', 'titre_id' => 1],
            ['code' => '11', 'titre' => 'CAPITAUX PROPRES ASSIMILES', 'titre_id' => 1],
            ['code' => '12', 'titre' => 'DETTES DE FINANCEMENT', 'titre_id' => 1],
            ['code' => '13', 'titre' => 'PROVISIONS DURABLES POUR RISQUES ET CHARGES', 'titre_id' => 1],

            // Titre 2: ACTIF IMMOBILISE
            ['code' => '20', 'titre' => 'IMMOBILISATIONS INCORPORELLES', 'titre_id' => 2],
            ['code' => '21', 'titre' => 'IMMOBILISATIONS CORPORELLES', 'titre_id' => 2],
            ['code' => '22', 'titre' => 'IMMOBILISATIONS FINANCIERES', 'titre_id' => 2],

            // Titre 3: STOCKS ET EN-COURS
            ['code' => '30', 'titre' => 'ACHATS DE MARCHANDISES', 'titre_id' => 3],
            ['code' => '31', 'titre' => 'STOCKS DE MARCHANDISES', 'titre_id' => 3],
            ['code' => '32', 'titre' => 'ACHATS DE MATIERES PREMIERES ET AUTRES APPROVISIONNEMENTS', 'titre_id' => 3],
            ['code' => '33', 'titre' => 'STOCKS DE MATIERES PREMIERES ET AUTRES APPROVISIONNEMENTS', 'titre_id' => 3],
            ['code' => '34', 'titre' => 'EN-COURS DE PRODUCTION DE BIENS', 'titre_id' => 3],
            ['code' => '35', 'titre' => 'STOCKS DE PRODUITS', 'titre_id' => 3],
            ['code' => '36', 'titre' => 'EN-COURS DE PRODUCTION DE SERVICES', 'titre_id' => 3],
            ['code' => '37', 'titre' => 'STOCKS DE PRODUITS INTERMEDIAIRES ET FINIS', 'titre_id' => 3],
            ['code' => '38', 'titre' => 'STOCKS DE PRODUITS RESIDUELS', 'titre_id' => 3],
            ['code' => '39', 'titre' => 'PROVISIONS POUR DEPRECIATION DES STOCKS ET EN-COURS', 'titre_id' => 3],

            // Titre 4: CREANCES ET DETTES
            ['code' => '40', 'titre' => 'FOURNISSEURS ET COMPTES RATTACHES', 'titre_id' => 4],
            ['code' => '41', 'titre' => 'PERSONNEL', 'titre_id' => 4],
            ['code' => '42', 'titre' => 'ORGANISMES SOCIAUX', 'titre_id' => 4],
            ['code' => '43', 'titre' => 'ETAT ET AUTRES COLLECTIVITES PUBLIQUES', 'titre_id' => 4],
            ['code' => '44', 'titre' => 'ASSOCIES', 'titre_id' => 4],
            ['code' => '45', 'titre' => 'AUTRES DEBITEURS ET CREDITEURS', 'titre_id' => 4],
            ['code' => '46', 'titre' => 'DECALAGES DE TEMPORISATION', 'titre_id' => 4],
            ['code' => '47', 'titre' => 'PROVISIONS POUR RISQUES ET CHARGES', 'titre_id' => 4],
            ['code' => '48', 'titre' => 'COMPTES DE REGULARISATION', 'titre_id' => 4],
            ['code' => '49', 'titre' => 'PROVISIONS POUR DEPRECIATION DES COMPTES DE TIERS', 'titre_id' => 4],

            // Titre 5: TRESORERIE
            ['code' => '50', 'titre' => 'VALEURS MOBILIERES DE PLACEMENT', 'titre_id' => 5],
            ['code' => '51', 'titre' => 'BANQUES, ETABLISSEMENTS FINANCIERS ET ASSIMILES 1', 'titre_id' => 5],
            ['code' => '52', 'titre' => 'INSTRUMENTS DE TRESORERIE', 'titre_id' => 5],
            ['code' => '53', 'titre' => 'CAISSE', 'titre_id' => 5],
            ['code' => '54', 'titre' => 'REGIES D\'AVANCES ET ACCREDITIFS', 'titre_id' => 5],
            ['code' => '55', 'titre' => 'BANQUES, ETABLISSEMENTS FINANCIERS ET ASSIMILES', 'titre_id' => 5],
            ['code' => '56', 'titre' => 'VIREMENTS INTERNES', 'titre_id' => 5],
            ['code' => '57', 'titre' => 'PROVISIONS POUR DEPRECIATION DES INSTRUMENTS DE TRESORERIE', 'titre_id' => 5],

            // Titre 6: COMPTES DE REGULARISATION
            ['code' => '60', 'titre' => 'CHARGES REPARTIES SUR PLUSIEURS EXERCICES', 'titre_id' => 6],
            ['code' => '61', 'titre' => 'PRODUITS REPARTIS SUR PLUSIEURS EXERCICES', 'titre_id' => 6],

            // Titre 7: COMPTES DE RESULTAT
            ['code' => '70', 'titre' => 'VENTES DE PRODUITS FINIS, DE PRODUITS INTERMEDIAIRES ET DE PRODUITS RESIDUELS', 'titre_id' => 7],
            ['code' => '71', 'titre' => 'PRODUCTION IMMOBILISEE', 'titre_id' => 7],
            ['code' => '72', 'titre' => 'PRODUCTION VENDUE (BIENS ET SERVICES)', 'titre_id' => 7],
            ['code' => '73', 'titre' => 'STOCKAGE ET TRANSPORT', 'titre_id' => 7],
            ['code' => '74', 'titre' => 'AUTRES PRODUITS DE GESTION COURANTE', 'titre_id' => 7],
            ['code' => '75', 'titre' => 'AUTRES PRODUITS FINANCIERS', 'titre_id' => 7],
            ['code' => '76', 'titre' => 'PRODUITS EXCEPTIONNELS', 'titre_id' => 7],
            ['code' => '77', 'titre' => 'REPRISES SUR AMORTISSEMENTS ET PROVISIONS', 'titre_id' => 7],
            ['code' => '78', 'titre' => 'TRANSFERTS DE CHARGES', 'titre_id' => 7],
            ['code' => '79', 'titre' => 'IMPOTS SUR LES RESULTATS', 'titre_id' => 7],

            // Titre 8: COMPTES SPECIAUX
            ['code' => '80', 'titre' => 'ENGAGEMENTS HORS BILAN', 'titre_id' => 8],
            ['code' => '81', 'titre' => 'OPERATIONS EN PARTICIPATION', 'titre_id' => 8],
            ['code' => '82', 'titre' => 'OPERATIONS COMMUNES', 'titre_id' => 8],
            ['code' => '83', 'titre' => 'OPERATIONS DE CREDIT-BAIL', 'titre_id' => 8],
            ['code' => '84', 'titre' => 'OPERATIONS DE FACTORING', 'titre_id' => 8],
            ['code' => '85', 'titre' => 'OPERATIONS DE LEASING', 'titre_id' => 8],
            ['code' => '86', 'titre' => 'OPERATIONS DE VENTE A CREDIT', 'titre_id' => 8],
            ['code' => '87', 'titre' => 'OPERATIONS DE CREDIT-BAIL IMMOBILIER', 'titre_id' => 8],
            ['code' => '88', 'titre' => 'OPERATIONS DE CREDIT-BAIL MOBILIER', 'titre_id' => 8],
            ['code' => '89', 'titre' => 'OPERATIONS DE CREDIT-BAIL FINANCIER', 'titre_id' => 8],
        ];

        foreach ($chapitres as $chapitre) {
            Chapitre::create($chapitre);
        }
    }
}
