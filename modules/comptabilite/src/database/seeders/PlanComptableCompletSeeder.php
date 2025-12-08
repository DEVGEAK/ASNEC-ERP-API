<?php

namespace Asnec\Comptabilite\Database\Seeders;

use Asnec\Comptabilite\App\Models\PlanComptableInstance;
use Asnec\Comptabilite\App\Models\CategoriePlanComptable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PlanComptableCompletSeeder extends Seeder
{
    /**
     * Helper method pour créer un compte de manière idempotente
     */
    private function createCompte(array $attributes, array $values): PlanComptableInstance
    {
        return PlanComptableInstance::updateOrCreate($attributes, $values);
    }
    
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Récupérer le premier utilisateur pour created_by
        $userId = DB::table('users')->first()->id ?? 1;
        
        // Créer ou récupérer toutes les catégories nécessaires
        $categorieFinancement = CategoriePlanComptable::firstOrCreate(
            ['code' => 'FINANCEMENT'],
            [
                'name' => 'Financement permanent',
                'description' => 'Comptes de financement permanent (Classe 1)',
                'created_by' => $userId,
            ]
        );
        
        $categorieImmobilisation = CategoriePlanComptable::firstOrCreate(
            ['code' => 'IMMOBILISATION'],
            [
                'name' => 'Immobilisations',
                'description' => 'Comptes d\'immobilisations (Classe 2)',
                'created_by' => $userId,
            ]
        );
        
        $categorieStock = CategoriePlanComptable::firstOrCreate(
            ['code' => 'STOCK'],
            [
                'name' => 'Stocks',
                'description' => 'Comptes de stocks et en-cours (Classe 3)',
                'created_by' => $userId,
            ]
        );
        
        $categorieTiers = CategoriePlanComptable::firstOrCreate(
            ['code' => 'TIERS'],
            [
                'name' => 'Tiers',
                'description' => 'Comptes de tiers (Classe 4)',
                'created_by' => $userId,
            ]
        );
        
        $categorieFinancier = CategoriePlanComptable::firstOrCreate(
            ['code' => 'FINANCIER'],
            [
                'name' => 'Financier',
                'description' => 'Comptes financiers (Classe 5)',
                'created_by' => $userId,
            ]
        );
        
        $categorieCharge = CategoriePlanComptable::firstOrCreate(
            ['code' => 'CHARGE'],
            [
                'name' => 'Charges',
                'description' => 'Comptes de charges (Classe 6)',
                'created_by' => $userId,
            ]
        );
        
        $categorieProduit = CategoriePlanComptable::firstOrCreate(
            ['code' => 'PRODUIT'],
            [
                'name' => 'Produits',
                'description' => 'Comptes de produits (Classe 7)',
                'created_by' => $userId,
            ]
        );
        
        $categorieSpecial = CategoriePlanComptable::firstOrCreate(
            ['code' => 'SPECIAL'],
            [
                'name' => 'Comptes spéciaux',
                'description' => 'Comptes spéciaux (Classe 8)',
                'created_by' => $userId,
            ]
        );
        
        $this->command->info('📚 Création du plan comptable OHADA complet (Classes 1 à 8)...');
        
        // Stocker les IDs des comptes parents pour les relations
        $comptesParents = [];
        
        // ============================================
        // CLASSE 1 : FINANCEMENT PERMANENT (10-19)
        // ============================================
        $this->command->info('Création de la Classe 1 : Financement permanent...');
        
        // Classe 1 - Niveau 0
        $classe1 = PlanComptableInstance::updateOrCreate(
            ['code_plan_comptable' => '100000'],
            [
                'libelle' => 'Financement permanent',
                'code' => '1',
                'niveau' => 0,
                'type' => 'PASSIF',
                'nature' => 'PERMANENT',
                'categorie_plan_comptable_id' => $categorieFinancement?->id,
                'created_by' => $userId,
            ]
        );
        $comptesParents['1'] = $classe1->id;
        
        // 10 - Capitaux - Utiliser un code_plan_comptable unique
        $compte10 = PlanComptableInstance::updateOrCreate(
            ['code_plan_comptable' => '100010'],
            [
                'libelle' => 'Capitaux',
                'code' => '10',
                'niveau' => 1,
                'parent_id' => $classe1->id,
                'type' => 'PASSIF',
                'nature' => 'PERMANENT',
                'created_by' => $userId,
            ]
        );
        $comptesParents['10'] = $compte10->id;
        
        // 11 - Réserves
        $compte11 = PlanComptableInstance::firstOrCreate(
            ['code_plan_comptable' => '110000'],
            [
                'libelle' => 'Réserves',
                'code' => '11',
                'niveau' => 1,
                'parent_id' => $classe1->id,
                'type' => 'PASSIF',
                'nature' => 'PERMANENT',
                'created_by' => $userId,
            ]
        );
        $comptesParents['11'] = $compte11->id;
        
        // 12 - Report à nouveau
        PlanComptableInstance::firstOrCreate(
            ['code_plan_comptable' => '120000'],
            [
                'libelle' => 'Report à nouveau',
                'code' => '12',
                'niveau' => 1,
                'parent_id' => $classe1->id,
                'type' => 'PASSIF',
                'nature' => 'PERMANENT',
                'created_by' => $userId,
            ]
        );
        
        // 13 - Résultat net de l\'exercice
        PlanComptableInstance::firstOrCreate(
            ['code_plan_comptable' => '130000'],
            [
                'libelle' => 'Résultat net de l\'exercice',
                'code' => '13',
                'niveau' => 1,
                'parent_id' => $classe1->id,
                'type' => 'PASSIF',
                'nature' => 'PERMANENT',
                'created_by' => $userId,
            ]
        );
        
        // 15 - Subventions d\'investissement
        PlanComptableInstance::firstOrCreate(
            ['code_plan_comptable' => '150000'],
            [
                'libelle' => 'Subventions d\'investissement',
                'code' => '15',
                'niveau' => 1,
                'parent_id' => $classe1->id,
                'type' => 'PASSIF',
                'nature' => 'PERMANENT',
                'created_by' => $userId,
            ]
        );
        
        // 16 - Emprunts et dettes assimilées
        PlanComptableInstance::firstOrCreate(
            ['code_plan_comptable' => '160000'],
            [
                'libelle' => 'Emprunts et dettes assimilées',
                'code' => '16',
                'niveau' => 1,
                'parent_id' => $classe1->id,
                'type' => 'PASSIF',
                'nature' => 'PERMANENT',
                'created_by' => $userId,
            ]
        );
        
        // 17 - Dettes rattachées à des participations
        PlanComptableInstance::firstOrCreate(
            ['code_plan_comptable' => '170000'],
            [
                'libelle' => 'Dettes rattachées à des participations',
                'code' => '17',
                'niveau' => 1,
                'parent_id' => $classe1->id,
                'type' => 'PASSIF',
                'nature' => 'PERMANENT',
                'created_by' => $userId,
            ]
        );
        
        // 18 - Comptes de liaison des établissements et succursales
        PlanComptableInstance::firstOrCreate(
            ['code_plan_comptable' => '180000'],
            [
                'libelle' => 'Comptes de liaison des établissements et succursales',
                'code' => '18',
                'niveau' => 1,
                'parent_id' => $classe1->id,
                'type' => 'PASSIF',
                'nature' => 'PERMANENT',
                'created_by' => $userId,
            ]
        );
        
        // Sous-comptes de la classe 10
        $sousComptes10 = [
            ['code' => '101', 'code_plan_comptable' => '101000', 'libelle' => 'Capital social ou individuel'],
            ['code' => '1011', 'code_plan_comptable' => '101100', 'libelle' => 'Capital souscrit - non appelé'],
            ['code' => '1012', 'code_plan_comptable' => '101200', 'libelle' => 'Capital souscrit - appelé, non versé'],
            ['code' => '1013', 'code_plan_comptable' => '101300', 'libelle' => 'Capital souscrit - appelé, versé'],
            ['code' => '102', 'code_plan_comptable' => '102000', 'libelle' => 'Fonds associatifs'],
            ['code' => '103', 'code_plan_comptable' => '103000', 'libelle' => 'Comptes courants des associés'],
            ['code' => '104', 'code_plan_comptable' => '104000', 'libelle' => 'Primes liées au capital social'],
            ['code' => '105', 'code_plan_comptable' => '105000', 'libelle' => 'Écarts de réévaluation'],
            ['code' => '106', 'code_plan_comptable' => '106000', 'libelle' => 'Écarts d\'équivalence'],
            ['code' => '108', 'code_plan_comptable' => '108000', 'libelle' => 'Comptes de l\'exploitant'],
        ];
        
        foreach ($sousComptes10 as $compte) {
            PlanComptableInstance::firstOrCreate(
                ['code' => $compte['code'], 'niveau' => 2],
                array_merge($compte, [
                    'parent_id' => $compte10->id,
                    'type' => 'PASSIF',
                    'nature' => 'PERMANENT',
                    'created_by' => $userId,
                ])
            );
        }
        
        // ============================================
        // CLASSE 2 : ACTIF IMMOBILISÉ (20-29)
        // ============================================
        $this->command->info('Création de la Classe 2 : Actif immobilisé...');
        
        $classe2 = PlanComptableInstance::updateOrCreate(
            ['code_plan_comptable' => '200000'],
            [
                'libelle' => 'Actif immobilisé',
                'code' => '2',
                'niveau' => 0,
                'type' => 'ACTIF',
                'nature' => 'IMMOBILISE',
                'categorie_plan_comptable_id' => $categorieImmobilisation?->id,
                'created_by' => $userId,
            ]
        );
        $comptesParents['2'] = $classe2->id;
        
        // 20 - Immobilisations incorporelles - Utiliser un code_plan_comptable unique
        $compte20 = PlanComptableInstance::updateOrCreate(
            ['code_plan_comptable' => '200010'],
            [
                'libelle' => 'Immobilisations incorporelles',
                'code' => '20',
                'niveau' => 1,
                'parent_id' => $classe2->id,
                'type' => 'ACTIF',
                'nature' => 'IMMOBILISE',
                'categorie_plan_comptable_id' => $categorieImmobilisation?->id,
                'created_by' => $userId,
            ]
        );
        $comptesParents['20'] = $compte20->id;
        
        // 21 - Immobilisations corporelles
        $compte21 = PlanComptableInstance::updateOrCreate(
            ['code_plan_comptable' => '210000'],
            [
                'libelle' => 'Immobilisations corporelles',
                'code' => '21',
                'niveau' => 1,
                'parent_id' => $classe2->id,
                'type' => 'ACTIF',
                'nature' => 'IMMOBILISE',
                'categorie_plan_comptable_id' => $categorieImmobilisation?->id,
                'created_by' => $userId,
            ]
        );
        $comptesParents['21'] = $compte21->id;
        
        // 22 - Immobilisations corporelles en cours
        $compte22 = PlanComptableInstance::updateOrCreate(
            ['code_plan_comptable' => '220000'],
            [
                'libelle' => 'Immobilisations corporelles en cours',
                'code' => '22',
                'niveau' => 1,
                'parent_id' => $classe2->id,
                'type' => 'ACTIF',
                'nature' => 'IMMOBILISE',
                'categorie_plan_comptable_id' => $categorieImmobilisation?->id,
                'created_by' => $userId,
            ]
        );
        
        // 23 - Immobilisations en non-valeurs
        $compte23 = PlanComptableInstance::updateOrCreate(
            ['code_plan_comptable' => '230000'],
            [
                'libelle' => 'Immobilisations en non-valeurs',
                'code' => '23',
                'niveau' => 1,
                'parent_id' => $classe2->id,
                'type' => 'ACTIF',
                'nature' => 'IMMOBILISE',
                'categorie_plan_comptable_id' => $categorieImmobilisation?->id,
                'created_by' => $userId,
            ]
        );
        
        // 26 - Participations et créances rattachées à des participations
        $compte26 = PlanComptableInstance::updateOrCreate(
            ['code_plan_comptable' => '260000'],
            [
                'libelle' => 'Participations et créances rattachées à des participations',
                'code' => '26',
                'niveau' => 1,
                'parent_id' => $classe2->id,
                'type' => 'ACTIF',
                'nature' => 'IMMOBILISE',
                'categorie_plan_comptable_id' => $categorieImmobilisation?->id,
                'created_by' => $userId,
            ]
        );
        
        // 27 - Autres immobilisations financières
        $compte27 = PlanComptableInstance::updateOrCreate(
            ['code_plan_comptable' => '270000'],
            [
                'libelle' => 'Autres immobilisations financières',
                'code' => '27',
                'niveau' => 1,
                'parent_id' => $classe2->id,
                'type' => 'ACTIF',
                'nature' => 'IMMOBILISE',
                'categorie_plan_comptable_id' => $categorieImmobilisation?->id,
                'created_by' => $userId,
            ]
        );
        
        // 28 - Amortissements des immobilisations
        $compte28 = PlanComptableInstance::updateOrCreate(
            ['code_plan_comptable' => '280000'],
            [
                'libelle' => 'Amortissements des immobilisations',
                'code' => '28',
                'niveau' => 1,
                'parent_id' => $classe2->id,
                'type' => 'ACTIF',
                'nature' => 'IMMOBILISE',
                'categorie_plan_comptable_id' => $categorieImmobilisation?->id,
                'created_by' => $userId,
            ]
        );
        
        // 29 - Provisions pour dépréciation des immobilisations
        $compte29 = PlanComptableInstance::updateOrCreate(
            ['code_plan_comptable' => '290000'],
            [
                'libelle' => 'Provisions pour dépréciation des immobilisations',
                'code' => '29',
                'niveau' => 1,
                'parent_id' => $classe2->id,
                'type' => 'ACTIF',
                'nature' => 'IMMOBILISE',
                'categorie_plan_comptable_id' => $categorieImmobilisation?->id,
                'created_by' => $userId,
            ]
        );
        
        // Sous-comptes de la classe 20
        $sousComptes20 = [
            ['code' => '201', 'code_plan_comptable' => '201000', 'libelle' => 'Frais d\'établissement'],
            ['code' => '203', 'code_plan_comptable' => '203000', 'libelle' => 'Frais de recherche et de développement'],
            ['code' => '205', 'code_plan_comptable' => '205000', 'libelle' => 'Concessions et droits similaires'],
            ['code' => '206', 'code_plan_comptable' => '206000', 'libelle' => 'Droit au bail'],
            ['code' => '207', 'code_plan_comptable' => '207000', 'libelle' => 'Fonds commercial'],
            ['code' => '208', 'code_plan_comptable' => '208000', 'libelle' => 'Autres immobilisations incorporelles'],
        ];
        
        foreach ($sousComptes20 as $compte) {
            PlanComptableInstance::updateOrCreate(['code_plan_comptable' => $compte['code_plan_comptable']], array_merge($compte, [
                'niveau' => 2,
                'parent_id' => $compte20->id,
                'type' => 'ACTIF',
                'nature' => 'IMMOBILISE',
                'categorie_plan_comptable_id' => $categorieImmobilisation?->id,
                'created_by' => $userId,
            ]));
        }
        
        // Sous-comptes de la classe 21
        $sousComptes21 = [
            ['code' => '211', 'code_plan_comptable' => '211000', 'libelle' => 'Terrains'],
            ['code' => '212', 'code_plan_comptable' => '212000', 'libelle' => 'Agencements, aménagements de terrains'],
            ['code' => '213', 'code_plan_comptable' => '213000', 'libelle' => 'Constructions'],
            ['code' => '214', 'code_plan_comptable' => '214000', 'libelle' => 'Constructions sur sol d\'autrui'],
            ['code' => '215', 'code_plan_comptable' => '215000', 'libelle' => 'Installations techniques, matériel et outillage industriels'],
            ['code' => '216', 'code_plan_comptable' => '216000', 'libelle' => 'Matériel de transport'],
            ['code' => '218', 'code_plan_comptable' => '218000', 'libelle' => 'Autres immobilisations corporelles'],
            ['code' => '2181', 'code_plan_comptable' => '218100', 'libelle' => 'Matériel de bureau et matériel informatique'],
            ['code' => '2182', 'code_plan_comptable' => '218200', 'libelle' => 'Mobilier'],
            ['code' => '2183', 'code_plan_comptable' => '218300', 'libelle' => 'Agencements, installations'],
        ];
        
        foreach ($sousComptes21 as $compte) {
            PlanComptableInstance::updateOrCreate(
                ['code_plan_comptable' => $compte['code_plan_comptable']],
                array_merge($compte, [
                    'niveau' => 2,
                    'parent_id' => $compte21->id,
                    'type' => 'ACTIF',
                    'nature' => 'IMMOBILISE',
                    'categorie_plan_comptable_id' => $categorieImmobilisation?->id,
                    'created_by' => $userId,
                ])
            );
        }
        
        // ============================================
        // CLASSE 3 : STOCKS ET EN-COURS (30-39)
        // ============================================
        $this->command->info('Création de la Classe 3 : Stocks et en-cours...');
        
        $classe3 = PlanComptableInstance::updateOrCreate(
            ['code_plan_comptable' => '300000'],
            [
                'libelle' => 'Stocks et en-cours',
                'code' => '3',
                'niveau' => 0,
                'type' => 'ACTIF',
                'nature' => 'STOCK',
                'categorie_plan_comptable_id' => $categorieStock?->id,
                'created_by' => $userId,
            ]
        );
        $comptesParents['3'] = $classe3->id;
        
        // 31 - Matières premières et fournitures
        $compte31 = PlanComptableInstance::updateOrCreate(
            ['code_plan_comptable' => '310000'],
            [
                'libelle' => 'Matières premières et fournitures',
                'code' => '31',
                'niveau' => 1,
                'parent_id' => $classe3->id,
                'type' => 'ACTIF',
                'nature' => 'STOCK',
                'categorie_plan_comptable_id' => $categorieStock?->id,
                'created_by' => $userId,
            ]
        );
        
        // 32 - Autres approvisionnements
        $compte32 = PlanComptableInstance::updateOrCreate(
            ['code_plan_comptable' => '320000'],
            [
                'libelle' => 'Autres approvisionnements',
                'code' => '32',
                'niveau' => 1,
                'parent_id' => $classe3->id,
                'type' => 'ACTIF',
                'nature' => 'STOCK',
                'categorie_plan_comptable_id' => $categorieStock?->id,
                'created_by' => $userId,
            ]
        );
        
        // 33 - En-cours de production de biens
        $compte33 = PlanComptableInstance::updateOrCreate(
            ['code_plan_comptable' => '330000'],
            [
                'libelle' => 'En-cours de production de biens',
                'code' => '33',
                'niveau' => 1,
                'parent_id' => $classe3->id,
                'type' => 'ACTIF',
                'nature' => 'STOCK',
                'categorie_plan_comptable_id' => $categorieStock?->id,
                'created_by' => $userId,
            ]
        );
        
        // 34 - En-cours de production de services
        $compte34 = PlanComptableInstance::updateOrCreate(
            ['code_plan_comptable' => '340000'],
            [
                'libelle' => 'En-cours de production de services',
                'code' => '34',
                'niveau' => 1,
                'parent_id' => $classe3->id,
                'type' => 'ACTIF',
                'nature' => 'STOCK',
                'categorie_plan_comptable_id' => $categorieStock?->id,
                'created_by' => $userId,
            ]
        );
        
        // 35 - Stocks de produits
        $compte35 = PlanComptableInstance::updateOrCreate(
            ['code_plan_comptable' => '350000'],
            [
                'libelle' => 'Stocks de produits',
                'code' => '35',
                'niveau' => 1,
                'parent_id' => $classe3->id,
                'type' => 'ACTIF',
                'nature' => 'STOCK',
                'categorie_plan_comptable_id' => $categorieStock?->id,
                'created_by' => $userId,
            ]
        );
        
        // 37 - Stocks de marchandises
        $compte37 = PlanComptableInstance::updateOrCreate(
            ['code_plan_comptable' => '370000'],
            [
                'libelle' => 'Stocks de marchandises',
                'code' => '37',
                'niveau' => 1,
                'parent_id' => $classe3->id,
                'type' => 'ACTIF',
                'nature' => 'STOCK',
                'categorie_plan_comptable_id' => $categorieStock?->id,
                'created_by' => $userId,
            ]
        );
        
        // 39 - Provisions pour dépréciation des stocks et en-cours
        $compte39 = PlanComptableInstance::updateOrCreate(
            ['code_plan_comptable' => '390000'],
            [
                'libelle' => 'Provisions pour dépréciation des stocks et en-cours',
                'code' => '39',
                'niveau' => 1,
                'parent_id' => $classe3->id,
                'type' => 'ACTIF',
                'nature' => 'STOCK',
                'categorie_plan_comptable_id' => $categorieStock?->id,
                'created_by' => $userId,
            ]
        );
        
        // ============================================
        // CLASSE 4 : TIERS (40-49)
        // ============================================
        $this->command->info('Création de la Classe 4 : Tiers...');
        
        $classe4 = PlanComptableInstance::updateOrCreate(
            ['code_plan_comptable' => '400000'],
            [
                'libelle' => 'Tiers',
                'code' => '4',
                'niveau' => 0,
                'type' => 'ACTIF_PASSIF',
                'nature' => 'TIERS',
                'categorie_plan_comptable_id' => $categorieTiers?->id,
                'created_by' => $userId,
            ]
        );
        $comptesParents['4'] = $classe4->id;
        
        // 40 - Fournisseurs et comptes rattachés
        $compte40 = PlanComptableInstance::updateOrCreate(
            ['code_plan_comptable' => '400010'],
            [
                'libelle' => 'Fournisseurs et comptes rattachés',
                'code' => '40',
                'niveau' => 1,
                'parent_id' => $classe4->id,
                'type' => 'PASSIF',
                'nature' => 'TIERS',
                'categorie_plan_comptable_id' => $categorieTiers?->id,
                'created_by' => $userId,
            ]
        );
        
        // 41 - Clients et comptes rattachés
        $compte41 = PlanComptableInstance::updateOrCreate(
            ['code_plan_comptable' => '410000'],
            [
                'libelle' => 'Clients et comptes rattachés',
                'code' => '41',
                'niveau' => 1,
                'parent_id' => $classe4->id,
                'type' => 'ACTIF',
                'nature' => 'TIERS',
                'categorie_plan_comptable_id' => $categorieTiers?->id,
                'created_by' => $userId,
            ]
        );
        
        // 42 - Personnel et comptes rattachés
        $compte42 = PlanComptableInstance::updateOrCreate(['code_plan_comptable' => '420000'], [
            'code_plan_comptable' => '420000',
            'libelle' => 'Personnel et comptes rattachés',
            'code' => '42',
            'niveau' => 1,
            'parent_id' => $classe4->id,
            'type' => 'PASSIF',
            'nature' => 'TIERS',
            'created_by' => $userId,
        ]);
        
        // 43 - Sécurité sociale et autres organismes sociaux
        $compte43 = PlanComptableInstance::updateOrCreate(['code_plan_comptable' => '430000'], [
            'code_plan_comptable' => '430000',
            'libelle' => 'Sécurité sociale et autres organismes sociaux',
            'code' => '43',
            'niveau' => 1,
            'parent_id' => $classe4->id,
            'type' => 'PASSIF',
            'nature' => 'TIERS',
            'created_by' => $userId,
        ]);
        
        // 44 - État et autres collectivités publiques
        $compte44 = PlanComptableInstance::updateOrCreate(['code_plan_comptable' => '440000'], [
            'code_plan_comptable' => '440000',
            'libelle' => 'État et autres collectivités publiques',
            'code' => '44',
            'niveau' => 1,
            'parent_id' => $classe4->id,
            'type' => 'ACTIF_PASSIF',
            'nature' => 'TIERS',
            'created_by' => $userId,
        ]);
        
        // 45 - Groupe et associés
        $compte45 = PlanComptableInstance::updateOrCreate(['code_plan_comptable' => '450000'], [
            'code_plan_comptable' => '450000',
            'libelle' => 'Groupe et associés',
            'code' => '45',
            'niveau' => 1,
            'parent_id' => $classe4->id,
            'type' => 'ACTIF_PASSIF',
            'nature' => 'TIERS',
            'created_by' => $userId,
        ]);
        
        // 46 - Débiteurs divers et créditeurs divers
        $compte46 = PlanComptableInstance::updateOrCreate(['code_plan_comptable' => '460000'], [
            'code_plan_comptable' => '460000',
            'libelle' => 'Débiteurs divers et créditeurs divers',
            'code' => '46',
            'niveau' => 1,
            'parent_id' => $classe4->id,
            'type' => 'ACTIF_PASSIF',
            'nature' => 'TIERS',
            'created_by' => $userId,
        ]);
        
        // 47 - Comptes d\'attente
        $compte47 = PlanComptableInstance::updateOrCreate(['code_plan_comptable' => '470000'], [
            'code_plan_comptable' => '470000',
            'libelle' => 'Comptes d\'attente',
            'code' => '47',
            'niveau' => 1,
            'parent_id' => $classe4->id,
            'type' => 'ACTIF_PASSIF',
            'nature' => 'TIERS',
            'created_by' => $userId,
        ]);
        
        // 48 - Comptes de régularisation
        $compte48 = PlanComptableInstance::updateOrCreate(['code_plan_comptable' => '480000'], [
            'code_plan_comptable' => '480000',
            'libelle' => 'Comptes de régularisation',
            'code' => '48',
            'niveau' => 1,
            'parent_id' => $classe4->id,
            'type' => 'ACTIF_PASSIF',
            'nature' => 'TIERS',
            'created_by' => $userId,
        ]);
        
        // 49 - Provisions pour dépréciation des comptes de tiers
        $compte49 = PlanComptableInstance::updateOrCreate(['code_plan_comptable' => '490000'], [
            'code_plan_comptable' => '490000',
            'libelle' => 'Provisions pour dépréciation des comptes de tiers',
            'code' => '49',
            'niveau' => 1,
            'parent_id' => $classe4->id,
            'type' => 'ACTIF',
            'nature' => 'TIERS',
            'created_by' => $userId,
        ]);
        
        // Sous-comptes de la classe 40
        $sousComptes40 = [
            ['code' => '401', 'code_plan_comptable' => '401000', 'libelle' => 'Fournisseurs'],
            ['code' => '403', 'code_plan_comptable' => '403000', 'libelle' => 'Fournisseurs - Effets à payer'],
            ['code' => '404', 'code_plan_comptable' => '404000', 'libelle' => 'Fournisseurs d\'immobilisations'],
            ['code' => '408', 'code_plan_comptable' => '408000', 'libelle' => 'Fournisseurs - Factures non parvenues'],
        ];
        
        foreach ($sousComptes40 as $compte) {
            PlanComptableInstance::updateOrCreate(
                ['code_plan_comptable' => $compte['code_plan_comptable']],
                array_merge($compte, [
                    'niveau' => 2,
                    'parent_id' => $compte40->id,
                    'type' => 'PASSIF',
                    'nature' => 'TIERS',
                    'categorie_plan_comptable_id' => $categorieTiers?->id,
                    'created_by' => $userId,
                ])
            );
        }
        
        // Sous-comptes de la classe 41
        $sousComptes41 = [
            ['code' => '411', 'code_plan_comptable' => '411000', 'libelle' => 'Clients'],
            ['code' => '413', 'code_plan_comptable' => '413000', 'libelle' => 'Clients - Effets à recevoir'],
            ['code' => '418', 'code_plan_comptable' => '418000', 'libelle' => 'Clients - Factures à établir'],
        ];
        
        foreach ($sousComptes41 as $compte) {
            PlanComptableInstance::updateOrCreate(
                ['code_plan_comptable' => $compte['code_plan_comptable']],
                array_merge($compte, [
                    'niveau' => 2,
                    'parent_id' => $compte41->id,
                    'type' => 'ACTIF',
                    'nature' => 'TIERS',
                    'categorie_plan_comptable_id' => $categorieTiers?->id,
                    'created_by' => $userId,
                ])
            );
        }
        
        // ============================================
        // CLASSE 5 : TRÉSORERIE (50-59)
        // ============================================
        $this->command->info('Création de la Classe 5 : Trésorerie...');
        
        $classe5 = PlanComptableInstance::updateOrCreate(
            ['code_plan_comptable' => '500000'],
            [
                'libelle' => 'Trésorerie',
                'code' => '5',
                'niveau' => 0,
                'type' => 'ACTIF',
                'nature' => 'TRESORERIE',
                'categorie_plan_comptable_id' => $categorieFinancier?->id,
                'created_by' => $userId,
            ]
        );
        $comptesParents['5'] = $classe5->id;
        
        // 51 - Banques, établissements financiers et assimilés
        $compte51 = PlanComptableInstance::firstOrCreate(['code_plan_comptable' => $compte['code_plan_comptable']], [
            'code_plan_comptable' => '510000',
            'libelle' => 'Banques, établissements financiers et assimilés',
            'code' => '51',
            'niveau' => 1,
            'parent_id' => $classe5->id,
            'type' => 'ACTIF',
            'nature' => 'TRESORERIE',
            'created_by' => $userId,
        ]);
        
        // 52 - Institutions de microfinance
        $compte52 = PlanComptableInstance::firstOrCreate(['code_plan_comptable' => $compte['code_plan_comptable']], [
            'code_plan_comptable' => '520000',
            'libelle' => 'Institutions de microfinance',
            'code' => '52',
            'niveau' => 1,
            'parent_id' => $classe5->id,
            'type' => 'ACTIF',
            'nature' => 'TRESORERIE',
            'created_by' => $userId,
        ]);
        
        // 53 - Caisse
        $compte53 = PlanComptableInstance::firstOrCreate(['code_plan_comptable' => $compte['code_plan_comptable']], [
            'code_plan_comptable' => '530000',
            'libelle' => 'Caisse',
            'code' => '53',
            'niveau' => 1,
            'parent_id' => $classe5->id,
            'type' => 'ACTIF',
            'nature' => 'TRESORERIE',
            'created_by' => $userId,
        ]);
        
        // 54 - Régies d\'avances et d\'accréditifs
        $compte54 = PlanComptableInstance::firstOrCreate(['code_plan_comptable' => $compte['code_plan_comptable']], [
            'code_plan_comptable' => '540000',
            'libelle' => 'Régies d\'avances et d\'accréditifs',
            'code' => '54',
            'niveau' => 1,
            'parent_id' => $classe5->id,
            'type' => 'ACTIF',
            'nature' => 'TRESORERIE',
            'created_by' => $userId,
        ]);
        
        // 58 - Virements internes
        $compte58 = PlanComptableInstance::firstOrCreate(['code_plan_comptable' => $compte['code_plan_comptable']], [
            'code_plan_comptable' => '580000',
            'libelle' => 'Virements internes',
            'code' => '58',
            'niveau' => 1,
            'parent_id' => $classe5->id,
            'type' => 'ACTIF',
            'nature' => 'TRESORERIE',
            'created_by' => $userId,
        ]);
        
        // Sous-comptes de la classe 51
        $sousComptes51 = [
            ['code' => '512', 'code_plan_comptable' => '512000', 'libelle' => 'Banques'],
            ['code' => '514', 'code_plan_comptable' => '514000', 'libelle' => 'Chèques postaux'],
            ['code' => '519', 'code_plan_comptable' => '519000', 'libelle' => 'Concours bancaires courants'],
        ];
        
        foreach ($sousComptes51 as $compte) {
            PlanComptableInstance::updateOrCreate(['code_plan_comptable' => $compte['code_plan_comptable']], array_merge($compte, [
                'niveau' => 2,
                'parent_id' => $compte51->id,
                'type' => 'ACTIF',
                'nature' => 'TRESORERIE',
                'created_by' => $userId,
            ]));
        }
        
        // ============================================
        // CLASSE 6 : CHARGES (60-69)
        // ============================================
        $this->command->info('Création de la Classe 6 : Charges...');
        
        $classe6 = PlanComptableInstance::firstOrCreate(['code_plan_comptable' => $compte['code_plan_comptable']], [
            'code_plan_comptable' => '600000',
            'libelle' => 'Charges',
            'code' => '6',
            'niveau' => 0,
            'type' => 'CHARGE',
            'nature' => 'CHARGE',
            'categorie_plan_comptable_id' => $categorieCharge?->id,
            'created_by' => $userId,
        ]);
        $comptesParents['6'] = $classe6->id;
        
        // 60 - Achats
        $compte60 = PlanComptableInstance::firstOrCreate(['code_plan_comptable' => $compte['code_plan_comptable']], [
            'code_plan_comptable' => '600000',
            'libelle' => 'Achats',
            'code' => '60',
            'niveau' => 1,
            'parent_id' => $classe6->id,
            'type' => 'CHARGE',
            'nature' => 'CHARGE',
            'categorie_plan_comptable_id' => $categorieCharge?->id,
            'created_by' => $userId,
        ]);
        $comptesParents['60'] = $compte60->id;
        
        // 61 - Services extérieurs
        $compte61 = PlanComptableInstance::firstOrCreate(['code_plan_comptable' => $compte['code_plan_comptable']], [
            'code_plan_comptable' => '610000',
            'libelle' => 'Services extérieurs',
            'code' => '61',
            'niveau' => 1,
            'parent_id' => $classe6->id,
            'type' => 'CHARGE',
            'nature' => 'CHARGE',
            'categorie_plan_comptable_id' => $categorieCharge?->id,
            'created_by' => $userId,
        ]);
        
        // 62 - Autres services extérieurs
        $compte62 = PlanComptableInstance::firstOrCreate(['code_plan_comptable' => $compte['code_plan_comptable']], [
            'code_plan_comptable' => '620000',
            'libelle' => 'Autres services extérieurs',
            'code' => '62',
            'niveau' => 1,
            'parent_id' => $classe6->id,
            'type' => 'CHARGE',
            'nature' => 'CHARGE',
            'categorie_plan_comptable_id' => $categorieCharge?->id,
            'created_by' => $userId,
        ]);
        
        // 63 - Impôts, taxes et versements assimilés
        $compte63 = PlanComptableInstance::firstOrCreate(['code_plan_comptable' => $compte['code_plan_comptable']], [
            'code_plan_comptable' => '630000',
            'libelle' => 'Impôts, taxes et versements assimilés',
            'code' => '63',
            'niveau' => 1,
            'parent_id' => $classe6->id,
            'type' => 'CHARGE',
            'nature' => 'CHARGE',
            'categorie_plan_comptable_id' => $categorieCharge?->id,
            'created_by' => $userId,
        ]);
        
        // 64 - Charges de personnel
        $compte64 = PlanComptableInstance::firstOrCreate(['code_plan_comptable' => $compte['code_plan_comptable']], [
            'code_plan_comptable' => '640000',
            'libelle' => 'Charges de personnel',
            'code' => '64',
            'niveau' => 1,
            'parent_id' => $classe6->id,
            'type' => 'CHARGE',
            'nature' => 'CHARGE',
            'categorie_plan_comptable_id' => $categorieCharge?->id,
            'created_by' => $userId,
        ]);
        
        // 65 - Autres charges de gestion courante
        $compte65 = PlanComptableInstance::firstOrCreate(['code_plan_comptable' => $compte['code_plan_comptable']], [
            'code_plan_comptable' => '650000',
            'libelle' => 'Autres charges de gestion courante',
            'code' => '65',
            'niveau' => 1,
            'parent_id' => $classe6->id,
            'type' => 'CHARGE',
            'nature' => 'CHARGE',
            'categorie_plan_comptable_id' => $categorieCharge?->id,
            'created_by' => $userId,
        ]);
        
        // 66 - Charges financières
        $compte66 = PlanComptableInstance::firstOrCreate(['code_plan_comptable' => $compte['code_plan_comptable']], [
            'code_plan_comptable' => '660000',
            'libelle' => 'Charges financières',
            'code' => '66',
            'niveau' => 1,
            'parent_id' => $classe6->id,
            'type' => 'CHARGE',
            'nature' => 'CHARGE',
            'categorie_plan_comptable_id' => $categorieCharge?->id,
            'created_by' => $userId,
        ]);
        
        // 67 - Charges exceptionnelles
        $compte67 = PlanComptableInstance::firstOrCreate(['code_plan_comptable' => $compte['code_plan_comptable']], [
            'code_plan_comptable' => '670000',
            'libelle' => 'Charges exceptionnelles',
            'code' => '67',
            'niveau' => 1,
            'parent_id' => $classe6->id,
            'type' => 'CHARGE',
            'nature' => 'CHARGE',
            'categorie_plan_comptable_id' => $categorieCharge?->id,
            'created_by' => $userId,
        ]);
        
        // 68 - Dotations aux amortissements et aux provisions
        $compte68 = PlanComptableInstance::firstOrCreate(['code_plan_comptable' => $compte['code_plan_comptable']], [
            'code_plan_comptable' => '680000',
            'libelle' => 'Dotations aux amortissements et aux provisions',
            'code' => '68',
            'niveau' => 1,
            'parent_id' => $classe6->id,
            'type' => 'CHARGE',
            'nature' => 'CHARGE',
            'categorie_plan_comptable_id' => $categorieCharge?->id,
            'created_by' => $userId,
        ]);
        
        // 69 - Participation des salariés, impôts sur les bénéfices et assimilés
        $compte69 = PlanComptableInstance::firstOrCreate(['code_plan_comptable' => $compte['code_plan_comptable']], [
            'code_plan_comptable' => '690000',
            'libelle' => 'Participation des salariés, impôts sur les bénéfices et assimilés',
            'code' => '69',
            'niveau' => 1,
            'parent_id' => $classe6->id,
            'type' => 'CHARGE',
            'nature' => 'CHARGE',
            'categorie_plan_comptable_id' => $categorieCharge?->id,
            'created_by' => $userId,
        ]);
        
        // Sous-comptes de la classe 60
        $sousComptes60 = [
            ['code' => '601', 'code_plan_comptable' => '601000', 'libelle' => 'Achats stockés - Matières premières'],
            ['code' => '602', 'code_plan_comptable' => '602000', 'libelle' => 'Achats stockés - Autres approvisionnements'],
            ['code' => '603', 'code_plan_comptable' => '603000', 'libelle' => 'Variations des stocks'],
            ['code' => '604', 'code_plan_comptable' => '604000', 'libelle' => 'Achats d\'études et de prestations'],
            ['code' => '605', 'code_plan_comptable' => '605000', 'libelle' => 'Achats de matériel, équipements et travaux'],
            ['code' => '606', 'code_plan_comptable' => '606000', 'libelle' => 'Achats non stockés de matières et fournitures'],
            ['code' => '607', 'code_plan_comptable' => '607000', 'libelle' => 'Achats de marchandises'],
            ['code' => '608', 'code_plan_comptable' => '608000', 'libelle' => 'Achats non stockés - Autres'],
            ['code' => '609', 'code_plan_comptable' => '609000', 'libelle' => 'Rabais, remises et ristournes obtenus sur achats'],
        ];
        
        foreach ($sousComptes60 as $compte) {
            PlanComptableInstance::updateOrCreate(['code_plan_comptable' => $compte['code_plan_comptable']], array_merge($compte, [
                'niveau' => 2,
                'parent_id' => $compte60->id,
                'type' => 'CHARGE',
                'nature' => 'CHARGE',
                'categorie_plan_comptable_id' => $categorieCharge?->id,
                'created_by' => $userId,
            ]));
        }
        
        // Sous-comptes de la classe 61
        $sousComptes61 = [
            ['code' => '611', 'code_plan_comptable' => '611000', 'libelle' => 'Sous-traitance générale'],
            ['code' => '612', 'code_plan_comptable' => '612000', 'libelle' => 'Redevances de crédit-bail'],
            ['code' => '613', 'code_plan_comptable' => '613000', 'libelle' => 'Locations'],
            ['code' => '614', 'code_plan_comptable' => '614000', 'libelle' => 'Charges locatives et de copropriété'],
            ['code' => '615', 'code_plan_comptable' => '615000', 'libelle' => 'Entretien et réparations'],
            ['code' => '616', 'code_plan_comptable' => '616000', 'libelle' => 'Primes d\'assurance'],
            ['code' => '617', 'code_plan_comptable' => '617000', 'libelle' => 'Études et recherches'],
            ['code' => '618', 'code_plan_comptable' => '618000', 'libelle' => 'Divers'],
        ];
        
        foreach ($sousComptes61 as $compte) {
            PlanComptableInstance::updateOrCreate(['code_plan_comptable' => $compte['code_plan_comptable']], array_merge($compte, [
                'niveau' => 2,
                'parent_id' => $compte61->id,
                'type' => 'CHARGE',
                'nature' => 'CHARGE',
                'categorie_plan_comptable_id' => $categorieCharge?->id,
                'created_by' => $userId,
            ]));
        }
        
        // Sous-comptes de la classe 62
        $sousComptes62 = [
            ['code' => '621', 'code_plan_comptable' => '621000', 'libelle' => 'Personnel extérieur à l\'entreprise'],
            ['code' => '622', 'code_plan_comptable' => '622000', 'libelle' => 'Rémunérations d\'intermédiaires et honoraires'],
            ['code' => '623', 'code_plan_comptable' => '623000', 'libelle' => 'Publicité, publications, relations publiques'],
            ['code' => '624', 'code_plan_comptable' => '624000', 'libelle' => 'Transports de biens et transports collectifs du personnel'],
            ['code' => '625', 'code_plan_comptable' => '625000', 'libelle' => 'Déplacements, missions et réceptions'],
            ['code' => '626', 'code_plan_comptable' => '626000', 'libelle' => 'Services bancaires et assimilés'],
            ['code' => '627', 'code_plan_comptable' => '627000', 'libelle' => 'Services et comptes de la régie d\'avances et d\'accréditifs'],
            ['code' => '628', 'code_plan_comptable' => '628000', 'libelle' => 'Autres services extérieurs'],
        ];
        
        foreach ($sousComptes62 as $compte) {
            PlanComptableInstance::updateOrCreate(['code_plan_comptable' => $compte['code_plan_comptable']], array_merge($compte, [
                'niveau' => 2,
                'parent_id' => $compte62->id,
                'type' => 'CHARGE',
                'nature' => 'CHARGE',
                'categorie_plan_comptable_id' => $categorieCharge?->id,
                'created_by' => $userId,
            ]));
        }
        
        // ============================================
        // CLASSE 7 : PRODUITS (70-79)
        // ============================================
        $this->command->info('Création de la Classe 7 : Produits...');
        
        $classe7 = PlanComptableInstance::updateOrCreate(
            ['code_plan_comptable' => '700000'],
            [
                'libelle' => 'Produits',
                'code' => '7',
                'niveau' => 0,
                'type' => 'PRODUIT',
                'nature' => 'PRODUIT',
                'categorie_plan_comptable_id' => $categorieProduit?->id,
                'created_by' => $userId,
            ]
        );
        $comptesParents['7'] = $classe7->id;
        
        // 70 - Ventes
        $compte70 = PlanComptableInstance::firstOrCreate(['code_plan_comptable' => $compte['code_plan_comptable']], [
            'code_plan_comptable' => '700000',
            'libelle' => 'Ventes',
            'code' => '70',
            'niveau' => 1,
            'parent_id' => $classe7->id,
            'type' => 'PRODUIT',
            'nature' => 'PRODUIT',
            'created_by' => $userId,
        ]);
        
        // 71 - Production stockée
        $compte71 = PlanComptableInstance::firstOrCreate(['code_plan_comptable' => $compte['code_plan_comptable']], [
            'code_plan_comptable' => '710000',
            'libelle' => 'Production stockée',
            'code' => '71',
            'niveau' => 1,
            'parent_id' => $classe7->id,
            'type' => 'PRODUIT',
            'nature' => 'PRODUIT',
            'created_by' => $userId,
        ]);
        
        // 72 - Production immobilisée
        $compte72 = PlanComptableInstance::firstOrCreate(['code_plan_comptable' => $compte['code_plan_comptable']], [
            'code_plan_comptable' => '720000',
            'libelle' => 'Production immobilisée',
            'code' => '72',
            'niveau' => 1,
            'parent_id' => $classe7->id,
            'type' => 'PRODUIT',
            'nature' => 'PRODUIT',
            'created_by' => $userId,
        ]);
        
        // 74 - Subventions d\'exploitation
        $compte74 = PlanComptableInstance::firstOrCreate(['code_plan_comptable' => $compte['code_plan_comptable']], [
            'code_plan_comptable' => '740000',
            'libelle' => 'Subventions d\'exploitation',
            'code' => '74',
            'niveau' => 1,
            'parent_id' => $classe7->id,
            'type' => 'PRODUIT',
            'nature' => 'PRODUIT',
            'created_by' => $userId,
        ]);
        
        // 75 - Autres produits de gestion courante
        $compte75 = PlanComptableInstance::firstOrCreate(['code_plan_comptable' => $compte['code_plan_comptable']], [
            'code_plan_comptable' => '750000',
            'libelle' => 'Autres produits de gestion courante',
            'code' => '75',
            'niveau' => 1,
            'parent_id' => $classe7->id,
            'type' => 'PRODUIT',
            'nature' => 'PRODUIT',
            'created_by' => $userId,
        ]);
        
        // 76 - Produits financiers
        $compte76 = PlanComptableInstance::firstOrCreate(['code_plan_comptable' => $compte['code_plan_comptable']], [
            'code_plan_comptable' => '760000',
            'libelle' => 'Produits financiers',
            'code' => '76',
            'niveau' => 1,
            'parent_id' => $classe7->id,
            'type' => 'PRODUIT',
            'nature' => 'PRODUIT',
            'created_by' => $userId,
        ]);
        
        // 77 - Produits exceptionnels
        $compte77 = PlanComptableInstance::firstOrCreate(['code_plan_comptable' => $compte['code_plan_comptable']], [
            'code_plan_comptable' => '770000',
            'libelle' => 'Produits exceptionnels',
            'code' => '77',
            'niveau' => 1,
            'parent_id' => $classe7->id,
            'type' => 'PRODUIT',
            'nature' => 'PRODUIT',
            'created_by' => $userId,
        ]);
        
        // 78 - Reprises sur amortissements et provisions, transferts de charges
        $compte78 = PlanComptableInstance::firstOrCreate(['code_plan_comptable' => $compte['code_plan_comptable']], [
            'code_plan_comptable' => '780000',
            'libelle' => 'Reprises sur amortissements et provisions, transferts de charges',
            'code' => '78',
            'niveau' => 1,
            'parent_id' => $classe7->id,
            'type' => 'PRODUIT',
            'nature' => 'PRODUIT',
            'created_by' => $userId,
        ]);
        
        // 79 - Reprises sur provisions et transferts de charges
        $compte79 = PlanComptableInstance::firstOrCreate(['code_plan_comptable' => $compte['code_plan_comptable']], [
            'code_plan_comptable' => '790000',
            'libelle' => 'Reprises sur provisions et transferts de charges',
            'code' => '79',
            'niveau' => 1,
            'parent_id' => $classe7->id,
            'type' => 'PRODUIT',
            'nature' => 'PRODUIT',
            'created_by' => $userId,
        ]);
        
        // Sous-comptes de la classe 70
        $sousComptes70 = [
            ['code' => '701', 'code_plan_comptable' => '701000', 'libelle' => 'Ventes de produits finis'],
            ['code' => '702', 'code_plan_comptable' => '702000', 'libelle' => 'Ventes de produits intermédiaires'],
            ['code' => '703', 'code_plan_comptable' => '703000', 'libelle' => 'Ventes de produits résiduels'],
            ['code' => '704', 'code_plan_comptable' => '704000', 'libelle' => 'Prestations de services'],
            ['code' => '705', 'code_plan_comptable' => '705000', 'libelle' => 'Produits des activités annexes'],
            ['code' => '706', 'code_plan_comptable' => '706000', 'libelle' => 'Subventions d\'exploitation'],
            ['code' => '707', 'code_plan_comptable' => '707000', 'libelle' => 'Ventes de marchandises'],
            ['code' => '708', 'code_plan_comptable' => '708000', 'libelle' => 'Produits des activités annexes'],
            ['code' => '709', 'code_plan_comptable' => '709000', 'libelle' => 'Rabais, remises et ristournes accordés'],
        ];
        
        foreach ($sousComptes70 as $compte) {
            PlanComptableInstance::updateOrCreate(['code_plan_comptable' => $compte['code_plan_comptable']], array_merge($compte, [
                'niveau' => 2,
                'parent_id' => $compte70->id,
                'type' => 'PRODUIT',
                'nature' => 'PRODUIT',
                'created_by' => $userId,
            ]));
        }
        
        // ============================================
        // CLASSE 8 : COMPTES SPÉCIAUX (80-89)
        // ============================================
        $this->command->info('Création de la Classe 8 : Comptes spéciaux...');
        
        $classe8 = PlanComptableInstance::updateOrCreate(
            ['code_plan_comptable' => '800000'],
            [
                'libelle' => 'Comptes spéciaux',
                'code' => '8',
                'niveau' => 0,
                'type' => 'SPECIAL',
                'nature' => 'SPECIAL',
                'categorie_plan_comptable_id' => $categorieSpecial?->id,
                'created_by' => $userId,
            ]
        );
        $comptesParents['8'] = $classe8->id;
        
        // 80 - Comptes de liaison
        $compte80 = PlanComptableInstance::firstOrCreate(['code_plan_comptable' => $compte['code_plan_comptable']], [
            'code_plan_comptable' => '800000',
            'libelle' => 'Comptes de liaison',
            'code' => '80',
            'niveau' => 1,
            'parent_id' => $classe8->id,
            'type' => 'SPECIAL',
            'nature' => 'SPECIAL',
            'created_by' => $userId,
        ]);
        
        // 81 - Comptes de répartition périodique des charges et produits
        $compte81 = PlanComptableInstance::firstOrCreate(['code_plan_comptable' => $compte['code_plan_comptable']], [
            'code_plan_comptable' => '810000',
            'libelle' => 'Comptes de répartition périodique des charges et produits',
            'code' => '81',
            'niveau' => 1,
            'parent_id' => $classe8->id,
            'type' => 'SPECIAL',
            'nature' => 'SPECIAL',
            'created_by' => $userId,
        ]);
        
        // 82 - Comptes de gestion
        $compte82 = PlanComptableInstance::firstOrCreate(['code_plan_comptable' => $compte['code_plan_comptable']], [
            'code_plan_comptable' => '820000',
            'libelle' => 'Comptes de gestion',
            'code' => '82',
            'niveau' => 1,
            'parent_id' => $classe8->id,
            'type' => 'SPECIAL',
            'nature' => 'SPECIAL',
            'created_by' => $userId,
        ]);
        
        // 83 - Comptes de situation
        $compte83 = PlanComptableInstance::firstOrCreate(['code_plan_comptable' => $compte['code_plan_comptable']], [
            'code_plan_comptable' => '830000',
            'libelle' => 'Comptes de situation',
            'code' => '83',
            'niveau' => 1,
            'parent_id' => $classe8->id,
            'type' => 'SPECIAL',
            'nature' => 'SPECIAL',
            'created_by' => $userId,
        ]);
        
        // 84 - Comptes de répartition
        $compte84 = PlanComptableInstance::firstOrCreate(['code_plan_comptable' => $compte['code_plan_comptable']], [
            'code_plan_comptable' => '840000',
            'libelle' => 'Comptes de répartition',
            'code' => '84',
            'niveau' => 1,
            'parent_id' => $classe8->id,
            'type' => 'SPECIAL',
            'nature' => 'SPECIAL',
            'created_by' => $userId,
        ]);
        
        // 85 - Comptes de trésorerie
        $compte85 = PlanComptableInstance::firstOrCreate(['code_plan_comptable' => $compte['code_plan_comptable']], [
            'code_plan_comptable' => '850000',
            'libelle' => 'Comptes de trésorerie',
            'code' => '85',
            'niveau' => 1,
            'parent_id' => $classe8->id,
            'type' => 'SPECIAL',
            'nature' => 'SPECIAL',
            'created_by' => $userId,
        ]);
        
        // 86 - Comptes de régularisation
        $compte86 = PlanComptableInstance::firstOrCreate(['code_plan_comptable' => $compte['code_plan_comptable']], [
            'code_plan_comptable' => '860000',
            'libelle' => 'Comptes de régularisation',
            'code' => '86',
            'niveau' => 1,
            'parent_id' => $classe8->id,
            'type' => 'SPECIAL',
            'nature' => 'SPECIAL',
            'created_by' => $userId,
        ]);
        
        // 87 - Comptes de résultat
        $compte87 = PlanComptableInstance::firstOrCreate(['code_plan_comptable' => $compte['code_plan_comptable']], [
            'code_plan_comptable' => '870000',
            'libelle' => 'Comptes de résultat',
            'code' => '87',
            'niveau' => 1,
            'parent_id' => $classe8->id,
            'type' => 'SPECIAL',
            'nature' => 'SPECIAL',
            'created_by' => $userId,
        ]);
        
        // 88 - Comptes de récapitulation
        $compte88 = PlanComptableInstance::firstOrCreate(['code_plan_comptable' => $compte['code_plan_comptable']], [
            'code_plan_comptable' => '880000',
            'libelle' => 'Comptes de récapitulation',
            'code' => '88',
            'niveau' => 1,
            'parent_id' => $classe8->id,
            'type' => 'SPECIAL',
            'nature' => 'SPECIAL',
            'created_by' => $userId,
        ]);
        
        // 89 - Comptes de répartition des résultats
        $compte89 = PlanComptableInstance::firstOrCreate(['code_plan_comptable' => $compte['code_plan_comptable']], [
            'code_plan_comptable' => '890000',
            'libelle' => 'Comptes de répartition des résultats',
            'code' => '89',
            'niveau' => 1,
            'parent_id' => $classe8->id,
            'type' => 'SPECIAL',
            'nature' => 'SPECIAL',
            'created_by' => $userId,
        ]);
        
        // Mettre à jour les comptes sans catégorie en fonction de leur code
        $this->command->info('Mise à jour des catégories manquantes...');
        
        // Classe 1 - Financement
        PlanComptableInstance::whereNull('categorie_plan_comptable_id')
            ->where('code', 'LIKE', '1%')
            ->orWhere('code', 'LIKE', '10%')
            ->orWhere('code', 'LIKE', '11%')
            ->orWhere('code', 'LIKE', '12%')
            ->orWhere('code', 'LIKE', '13%')
            ->orWhere('code', 'LIKE', '15%')
            ->orWhere('code', 'LIKE', '16%')
            ->orWhere('code', 'LIKE', '17%')
            ->orWhere('code', 'LIKE', '18%')
            ->update(['categorie_plan_comptable_id' => $categorieFinancement->id]);
        
        // Classe 4 - Tiers
        PlanComptableInstance::whereNull('categorie_plan_comptable_id')
            ->where(function($q) {
                $q->where('code', 'LIKE', '4%')
                  ->orWhere('code', 'LIKE', '40%')
                  ->orWhere('code', 'LIKE', '41%')
                  ->orWhere('code', 'LIKE', '42%')
                  ->orWhere('code', 'LIKE', '43%')
                  ->orWhere('code', 'LIKE', '44%')
                  ->orWhere('code', 'LIKE', '45%')
                  ->orWhere('code', 'LIKE', '46%')
                  ->orWhere('code', 'LIKE', '47%')
                  ->orWhere('code', 'LIKE', '48%')
                  ->orWhere('code', 'LIKE', '49%');
            })
            ->update(['categorie_plan_comptable_id' => $categorieTiers->id]);
        
        // Classe 5 - Financier
        PlanComptableInstance::whereNull('categorie_plan_comptable_id')
            ->where(function($q) {
                $q->where('code', 'LIKE', '5%')
                  ->orWhere('code', 'LIKE', '51%')
                  ->orWhere('code', 'LIKE', '52%')
                  ->orWhere('code', 'LIKE', '53%')
                  ->orWhere('code', 'LIKE', '54%')
                  ->orWhere('code', 'LIKE', '58%');
            })
            ->update(['categorie_plan_comptable_id' => $categorieFinancier->id]);
        
        // Classe 7 - Produit
        PlanComptableInstance::whereNull('categorie_plan_comptable_id')
            ->where(function($q) {
                $q->where('code', 'LIKE', '7%')
                  ->orWhere('code', 'LIKE', '70%')
                  ->orWhere('code', 'LIKE', '71%')
                  ->orWhere('code', 'LIKE', '72%')
                  ->orWhere('code', 'LIKE', '74%')
                  ->orWhere('code', 'LIKE', '75%')
                  ->orWhere('code', 'LIKE', '76%')
                  ->orWhere('code', 'LIKE', '77%')
                  ->orWhere('code', 'LIKE', '78%')
                  ->orWhere('code', 'LIKE', '79%');
            })
            ->update(['categorie_plan_comptable_id' => $categorieProduit->id]);
        
        // Classe 8 - Special
        PlanComptableInstance::whereNull('categorie_plan_comptable_id')
            ->where(function($q) {
                $q->where('code', 'LIKE', '8%')
                  ->orWhere('code', 'LIKE', '80%')
                  ->orWhere('code', 'LIKE', '81%')
                  ->orWhere('code', 'LIKE', '82%')
                  ->orWhere('code', 'LIKE', '83%')
                  ->orWhere('code', 'LIKE', '84%')
                  ->orWhere('code', 'LIKE', '85%')
                  ->orWhere('code', 'LIKE', '86%')
                  ->orWhere('code', 'LIKE', '87%')
                  ->orWhere('code', 'LIKE', '88%')
                  ->orWhere('code', 'LIKE', '89%');
            })
            ->update(['categorie_plan_comptable_id' => $categorieSpecial->id]);
        
        $comptesSansCategorie = PlanComptableInstance::whereNull('categorie_plan_comptable_id')->count();
        $this->command->info('✅ Plan comptable OHADA complet créé avec succès !');
        $this->command->info('📊 Total des comptes créés : ' . PlanComptableInstance::count());
        $this->command->info('📋 Comptes sans catégorie restants : ' . $comptesSansCategorie);
    }
}

