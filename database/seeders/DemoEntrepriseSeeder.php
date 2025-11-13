<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;

class DemoEntrepriseSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->command->info('🚀 Démarrage du seeding des données de démonstration...');

        // Nettoyage des données existantes (pour éviter les doublons)
        $this->command->info('🧹 Nettoyage des données de démonstration existantes...');
        try {
            DB::statement('SET FOREIGN_KEY_CHECKS=0');
            DB::table('prestation_tarification')->where('status', 'active')->delete();
            DB::table('tarifications')->where('comments', 'LIKE', 'Tarif de démonstration%')->delete();
            DB::table('version_tarifications')->where('version', 'LIKE', 'V1.0-%')->delete();
            DB::table('services')->where('code_service_sys', 'LIKE', 'SRV%')->delete();
            DB::table('articles')->where('code_article_sys', 'LIKE', 'ART%')->delete();
            DB::table('taxes')->where('code_taxe', 'LIKE', 'TAX-%')->delete();
            DB::table('entreprises')->where('identifiant', 'LIKE', 'ENT%')->delete();
            DB::table('type_taxes')->whereIn('code', ['TVA', 'IS', 'IR', 'TP', 'TCA', 'TSS', 'TF', 'DD', 'AIB', 'CFCE'])->delete();
            DB::table('plan_comptable')->where('code_plan_comptable_sys', 'LIKE', 'PC%')->delete();
            DB::table('categorie_plan_comptable')->whereIn('name', ['Actif Immobilisé', 'Stocks', 'Tiers', 'Financier', 'Charges', 'Produits', 'Résultat', 'Analytique', 'Engagement', 'Spéciaux'])->delete();
            DB::table('statuts_juridiques')->whereIn('code', ['SARL', 'SA', 'SAS'])->delete();
            DB::table('secteur_activites_tiers')->whereIn('code_secteur_activite_tiers', ['SANTE', 'COMM', 'INDUS'])->delete();
            DB::table('prestations')->where('code_prestation', 'LIKE', 'PREST%')->delete();
            // Ne pas supprimer les catégories de prestations car elles peuvent ne pas avoir de colonne code

            // Nettoyage des données CRM
            DB::table('source_leads')->where('code_source_lead_sys', 'LIKE', 'SRC%')->delete();
            DB::table('type_activites_tiers')->where('code_type_activite_tiers_sys', 'LIKE', 'TACT%')->delete();
            DB::table('type_note_tiers')->where('code_type_note_tiers_sys', 'LIKE', 'TNOTE%')->delete();
            DB::table('type_relance_tiers')->where('code_type_relance_tiers_sys', 'LIKE', 'TREL%')->delete();
            DB::table('objet_relances')->whereIn('name', [
                'Suivi de devis', 'Facture impayée', 'Renouvellement contrat', 'Rendez-vous confirmé',
                'Information produit', 'Satisfaction client', 'Nouvelle offre', 'Mise à jour dossier',
                'Réactivation compte', 'Relance générale'
            ])->delete();
            DB::table('raison_perte')->whereIn('name', [
                'Prix trop élevé', 'Concurrent choisi', 'Budget insuffisant', 'Délai trop long',
                'Produit inadapté', 'Projet annulé', 'Mauvaise expérience passée', 'Manque de confiance',
                'Contact perdu', 'Autre raison'
            ])->delete();
            DB::table('raison_gagne')->whereIn('name', [
                'Meilleur prix', 'Qualité produit', 'Service client', 'Délai de livraison',
                'Recommandation', 'Expérience positive passée', 'Innovation', 'Proximité géographique',
                'Offre personnalisée', 'Relation de confiance'
            ])->delete();

            DB::statement('SET FOREIGN_KEY_CHECKS=1');
        } catch (\Exception $e) {
            DB::statement('SET FOREIGN_KEY_CHECKS=1');
            $this->command->warn('⚠️  Avertissement lors du nettoyage : ' . $e->getMessage());
        }
        $this->command->info('✅ Nettoyage terminé');

        // Créer un utilisateur de démonstration si nécessaire
        $user = DB::table('users')->first();
        if (!$user) {
            $userId = DB::table('users')->insertGetId([
                'name' => 'Admin Demo',
                'email' => 'admin@demo.com',
                'password' => Hash::make('password'),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $this->command->info('✅ Utilisateur de démonstration créé');
        } else {
            $userId = $user->id;
        }

        // 1. Catégories Plan Comptable
        $this->command->info('📊 Création des catégories plan comptable...');
        $categoriesPlanComptable = [];
        $categoriesData = [
            ['name' => 'Actif Immobilisé', 'description' => 'Comptes de classe 2 - Immobilisations'],
            ['name' => 'Stocks', 'description' => 'Comptes de classe 3 - Stocks et en-cours'],
            ['name' => 'Tiers', 'description' => 'Comptes de classe 4 - Comptes de tiers'],
            ['name' => 'Financier', 'description' => 'Comptes de classe 5 - Comptes financiers'],
            ['name' => 'Charges', 'description' => 'Comptes de classe 6 - Comptes de charges'],
            ['name' => 'Produits', 'description' => 'Comptes de classe 7 - Comptes de produits'],
            ['name' => 'Résultat', 'description' => 'Comptes de classe 8 - Comptes de résultats'],
            ['name' => 'Analytique', 'description' => 'Comptes de classe 9 - Comptabilité analytique'],
            ['name' => 'Engagement', 'description' => 'Comptes hors bilan - Engagements'],
            ['name' => 'Spéciaux', 'description' => 'Comptes spéciaux et comptes transitoires'],
        ];

        foreach ($categoriesData as $cat) {
            $categoriesPlanComptable[] = DB::table('categorie_plan_comptable')->insertGetId([
                'name' => $cat['name'],
                'description' => $cat['description'],
                'created_by' => $userId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
        $this->command->info('✅ ' . count($categoriesPlanComptable) . ' catégories plan comptable créées');

        // 2. Plan Comptable
        $this->command->info('📚 Création du plan comptable...');
        $plansComptables = [];
        $plansData = [
            ['code' => '101', 'libelle' => 'Capital social', 'niveau' => 1],
            ['code' => '211', 'libelle' => 'Terrains', 'niveau' => 1],
            ['code' => '215', 'libelle' => 'Installations techniques', 'niveau' => 1],
            ['code' => '218', 'libelle' => 'Matériel de bureau', 'niveau' => 1],
            ['code' => '401', 'libelle' => 'Fournisseurs', 'niveau' => 1],
            ['code' => '411', 'libelle' => 'Clients', 'niveau' => 1],
            ['code' => '512', 'libelle' => 'Banques', 'niveau' => 1],
            ['code' => '601', 'libelle' => 'Achats de marchandises', 'niveau' => 1],
            ['code' => '701', 'libelle' => 'Ventes de marchandises', 'niveau' => 1],
            ['code' => '707', 'libelle' => 'Ventes de prestations de services', 'niveau' => 1],
        ];

        foreach ($plansData as $index => $plan) {
            $plansComptables[] = DB::table('plan_comptable')->insertGetId([
                'code_plan_comptable_sys' => 'PC' . str_pad($index + 1, 6, '0', STR_PAD_LEFT),
                'code_plan_comptable' => $plan['code'],
                'code' => $plan['code'],
                'libelle' => $plan['libelle'],
                'niveau' => $plan['niveau'],
                'created_by' => $userId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
        $this->command->info('✅ ' . count($plansComptables) . ' comptes créés');

        // 3. Types de Taxe
        $this->command->info('💰 Création des types de taxe...');
        $typesTaxes = [];
        $typesData = [
            ['code' => 'TVA', 'name' => 'Taxe sur la Valeur Ajoutée', 'description' => 'TVA standard sur les ventes'],
            ['code' => 'IS', 'name' => 'Impôt sur les Sociétés', 'description' => 'Impôt sur les bénéfices des sociétés'],
            ['code' => 'IR', 'name' => 'Impôt sur le Revenu', 'description' => 'Impôt sur les revenus des personnes physiques'],
            ['code' => 'TP', 'name' => 'Taxe Professionnelle', 'description' => 'Taxe sur l\'activité professionnelle'],
            ['code' => 'TCA', 'name' => 'Taxe sur le Chiffre d\'Affaires', 'description' => 'Taxe proportionnelle au CA'],
            ['code' => 'TSS', 'name' => 'Taxe sur les Salaires', 'description' => 'Taxe calculée sur les salaires'],
            ['code' => 'TF', 'name' => 'Taxe Foncière', 'description' => 'Taxe sur les propriétés foncières'],
            ['code' => 'DD', 'name' => 'Droits de Douane', 'description' => 'Taxes sur les importations'],
            ['code' => 'AIB', 'name' => 'Acompte Impôt sur Bénéfices', 'description' => 'Acompte sur l\'impôt des bénéfices'],
            ['code' => 'CFCE', 'name' => 'Contribution Foncière', 'description' => 'Contribution sur les propriétés'],
        ];

        foreach ($typesData as $type) {
            $typesTaxes[] = DB::table('type_taxes')->insertGetId([
                'code' => $type['code'],
                'name' => $type['name'],
                'description' => $type['description'],
                'actif' => true,
                'created_by' => $userId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
        $this->command->info('✅ ' . count($typesTaxes) . ' types de taxe créés');

        // 4. Créer les secteurs d'activité et statuts juridiques nécessaires
        $this->command->info('🏢 Création des référentiels entreprise...');

        // Secteurs d'activité
        $secteursData = [
            ['code' => 'SANTE', 'name' => 'Santé'],
            ['code' => 'COMM', 'name' => 'Commerce'],
            ['code' => 'INDUS', 'name' => 'Industrie'],
        ];

        $secteursActivites = [];
        foreach ($secteursData as $index => $secteur) {
            $secteursActivites[] = DB::table('secteur_activites_tiers')->insertGetId([
                'code_secteur_activite_tiers_sys' => 'SECT' . str_pad($index + 1, 6, '0', STR_PAD_LEFT),
                'code_secteur_activite_tiers' => $secteur['code'],
                'name' => $secteur['name'],
                'slug' => strtolower($secteur['code']),
                'status' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // Statuts juridiques
        $statutsData = [
            ['code' => 'SARL', 'libelle' => 'Société à Responsabilité Limitée'],
            ['code' => 'SA', 'libelle' => 'Société Anonyme'],
            ['code' => 'SAS', 'libelle' => 'Société par Actions Simplifiée'],
        ];

        $statutsJuridiques = [];
        foreach ($statutsData as $statut) {
            $statutsJuridiques[] = DB::table('statuts_juridiques')->insertGetId([
                'code' => $statut['code'],
                'libelle' => $statut['libelle'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
        $this->command->info('✅ Référentiels entreprise créés');

        // 5. Entreprises
        $this->command->info('🏭 Création des entreprises...');
        $entreprises = [];
        $entreprisesData = [
            ['nom' => 'Clinique du Soleil', 'rc' => 'RC-2024-001', 'nif' => 'NIF-001'],
            ['nom' => 'Hôpital Central', 'rc' => 'RC-2024-002', 'nif' => 'NIF-002'],
            ['nom' => 'Laboratoire BioMed', 'rc' => 'RC-2024-003', 'nif' => 'NIF-003'],
            ['nom' => 'Centre Médical Plus', 'rc' => 'RC-2024-004', 'nif' => 'NIF-004'],
            ['nom' => 'Pharmacie Santé', 'rc' => 'RC-2024-005', 'nif' => 'NIF-005'],
            ['nom' => 'Cabinet Dentaire Expert', 'rc' => 'RC-2024-006', 'nif' => 'NIF-006'],
            ['nom' => 'Radiologie Moderne', 'rc' => 'RC-2024-007', 'nif' => 'NIF-007'],
            ['nom' => 'Urgences 24/7', 'rc' => 'RC-2024-008', 'nif' => 'NIF-008'],
            ['nom' => 'Maternité La Vie', 'rc' => 'RC-2024-009', 'nif' => 'NIF-009'],
            ['nom' => 'Centre de Rééducation', 'rc' => 'RC-2024-010', 'nif' => 'NIF-010'],
        ];

        foreach ($entreprisesData as $index => $entr) {
            $entrepriseId = DB::table('entreprises')->insertGetId([
                'identifiant' => 'ENT' . str_pad($index + 1, 6, '0', STR_PAD_LEFT),
                'nom_commercial' => $entr['nom'],
                'raison_sociale' => $entr['nom'] . ' SARL',
                'numero_registre_commerce' => $entr['rc'],
                'numero_identification_fiscale' => $entr['nif'],
                'numero_tva' => 'TVA-' . str_pad($index + 1, 8, '0', STR_PAD_LEFT),
                'capital_social' => rand(1000000, 10000000),
                'statut_juridique_id' => $statutsJuridiques[array_rand($statutsJuridiques)],
                'debut_exercice_fiscal' => '01-01',
                'fin_exercice_fiscal' => '12-31',
                'duree_exercice_mois' => 12,
                'secteur_activite_id' => $secteursActivites[array_rand($secteursActivites)],
                'regime_fiscal' => 'Réel Normal',
                'assujetti_tva' => true,
                'actif' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $entreprises[] = $entrepriseId;

            // 6. Créer les taxes pour chaque entreprise
            foreach (array_slice($typesTaxes, 0, 3) as $typeTaxeId) {
                DB::table('taxes')->insert([
                    'entreprise_id' => $entrepriseId,
                    'code_taxe' => 'TAX-' . $entrepriseId . '-' . $typeTaxeId,
                    'nom_taxe' => 'Taxe ' . $typeTaxeId . ' pour ' . $entr['nom'],
                    'type_taxe_id' => $typeTaxeId,
                    'taux' => rand(5, 20) + (rand(0, 99) / 100),
                    'compte_collecte' => $plansComptables[array_rand($plansComptables)],
                    'compte_deduction' => $plansComptables[array_rand($plansComptables)],
                    'periodicite' => ['MENSUELLE', 'TRIMESTRIELLE', 'ANNUELLE'][array_rand(['MENSUELLE', 'TRIMESTRIELLE', 'ANNUELLE'])],
                    'description' => 'Taxe de démonstration',
                    'statut' => 'ACTIF',
                    'date_debut_validite' => Carbon::now()->subMonths(6),
                    'date_fin_validite' => Carbon::now()->addYears(2),
                    'created_by' => $userId,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
        $this->command->info('✅ ' . count($entreprises) . ' entreprises créées avec leurs taxes');

        // 7. Créer les catégories de prestations
        $this->command->info('📦 Création des catégories de prestations...');
        $categoriesPrestations = [];
        $catPrestData = [
            ['name' => 'Consultations', 'code' => 'CONS'],
            ['name' => 'Examens', 'code' => 'EXAM'],
            ['name' => 'Interventions', 'code' => 'INTERV'],
            ['name' => 'Médicaments', 'code' => 'MEDIC'],
            ['name' => 'Fournitures', 'code' => 'FOURN'],
        ];

        foreach ($catPrestData as $index => $cat) {
            $existing = DB::table('categorie_prestations')->where('name', $cat['name'])->first();
            if ($existing) {
                $categoriesPrestations[] = $existing->id;
            } else {
                $categoriesPrestations[] = DB::table('categorie_prestations')->insertGetId([
                    'code_categorie_prestation_sys' => 'CATPREST' . str_pad($index + 1, 6, '0', STR_PAD_LEFT),
                    'code_categorie_prestation' => $cat['code'],
                    'name' => $cat['name'],
                    'slug' => strtolower($cat['code']),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
        $this->command->info('✅ ' . count($categoriesPrestations) . ' catégories de prestations disponibles');

        // 8. Créer les prestations
        $this->command->info('🎯 Création des prestations...');
        $prestations = [];
        $prestationsData = [
            'Consultation générale', 'Analyse sanguine', 'Radiographie',
            'Échographie', 'Scanner', 'IRM', 'ECG', 'Vaccination',
            'Pansement', 'Injection'
        ];

        foreach ($prestationsData as $prest) {
            $prestations[] = DB::table('prestations')->insertGetId([
                'name' => $prest,
                'code_prestation' => 'PREST' . str_pad(count($prestations) + 1, 6, '0', STR_PAD_LEFT),
                'designation_commerciale' => $prest,
                'description' => 'Prestation de démonstration - ' . $prest,
                'slug' => strtolower(str_replace(' ', '-', $prest)),
                'type' => ['ARTICLE', 'SERVICE'][array_rand(['ARTICLE', 'SERVICE'])],
                'tag' => ['EXAMEN', 'SOIN', 'MEDICAMENT', 'PRESTATION'][array_rand(['EXAMEN', 'SOIN', 'MEDICAMENT', 'PRESTATION'])],
                'module' => 'HEALTH',
                'is_active' => true,
                'destine_vente' => true,
                'acompte_autorise' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
        $this->command->info('✅ ' . count($prestations) . ' prestations créées');

        // 9. Articles
        $this->command->info('📦 Création des articles...');
        $articlesData = [
            ['designation' => 'Seringue 5ml', 'code' => 'ART-001', 'stock_min' => 100],
            ['designation' => 'Compresses stériles', 'code' => 'ART-002', 'stock_min' => 200],
            ['designation' => 'Gants latex (boîte)', 'code' => 'ART-003', 'stock_min' => 50],
            ['designation' => 'Masque chirurgical', 'code' => 'ART-004', 'stock_min' => 500],
            ['designation' => 'Alcool 70°', 'code' => 'ART-005', 'stock_min' => 30],
            ['designation' => 'Désinfectant', 'code' => 'ART-006', 'stock_min' => 20],
            ['designation' => 'Pansement adhésif', 'code' => 'ART-007', 'stock_min' => 150],
            ['designation' => 'Thermomètre digital', 'code' => 'ART-008', 'stock_min' => 25],
            ['designation' => 'Tensiomètre', 'code' => 'ART-009', 'stock_min' => 10],
            ['designation' => 'Stéthoscope', 'code' => 'ART-010', 'stock_min' => 15],
        ];

        foreach ($articlesData as $index => $art) {
            DB::table('articles')->insert([
                'code_article' => $art['code'],
                'code_article_sys' => 'ART' . str_pad($index + 1, 6, '0', STR_PAD_LEFT),
                'designation' => $art['designation'],
                'designation_commerciale' => $art['designation'],
                'description' => 'Article de démonstration - ' . $art['designation'],
                'prestation_id' => $prestations[array_rand($prestations)],
                'categorie_prestation_id' => $categoriesPrestations[array_rand($categoriesPrestations)],
                'destine_vente' => true,
                'perissable' => rand(0, 1) == 1,
                'acompte_autorise' => true,
                'stock_minimum' => $art['stock_min'],
                'unite_mesure' => 'PCS',
                'is_active' => true,
                'created_by' => $userId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
        $this->command->info('✅ ' . count($articlesData) . ' articles créés');

        // 10. Services
        $this->command->info('🛠️ Création des services...');
        $servicesData = [
            'Consultation spécialisée cardiologie',
            'Consultation dentaire',
            'Radiologie standard',
            'Échographie abdominale',
            'Analyse biologique complète',
            'Vaccination enfant',
            'Soin infirmier à domicile',
            'Kinésithérapie (séance)',
            'Consultation ophtalmologique',
            'Bilan sanguin complet',
        ];

        foreach ($servicesData as $index => $serv) {
            DB::table('services')->insert([
                'code_service' => 'SRV-' . str_pad($index + 1, 3, '0', STR_PAD_LEFT),
                'code_service_sys' => 'SRV' . str_pad($index + 1, 6, '0', STR_PAD_LEFT),
                'designation' => $serv,
                'description' => 'Service de démonstration - ' . $serv,
                'categorie_prestation_id' => $categoriesPrestations[array_rand($categoriesPrestations)],
                'destine_vente' => true,
                'acompte_autorise' => true,
                'is_active' => true,
                'is_free' => false,
                'prestation_id' => $prestations[array_rand($prestations)],
                'created_by' => $userId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
        $this->command->info('✅ ' . count($servicesData) . ' services créés');

        // 11. Versions de Tarification
        $this->command->info('💵 Création des versions de tarification...');
        $versionTarif = DB::table('version_tarifications')->insertGetId([
            'version' => 'V1.0-2024',
            'date_debut' => Carbon::now()->startOfYear(),
            'date_fin' => Carbon::now()->endOfYear(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->command->info('✅ Version de tarification créée');

        // 12. Tarifications
        $this->command->info('💰 Création des tarifications...');
        $tarifications = [];
        for ($i = 0; $i < 10; $i++) {
            $tarifications[] = DB::table('tarifications')->insertGetId([
                'version_tarification_id' => $versionTarif,
                'price' => rand(500, 50000) + (rand(0, 99) / 100),
                'comments' => 'Tarif de démonstration ' . ($i + 1),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
        $this->command->info('✅ ' . count($tarifications) . ' tarifications créées');

        // 13. Lier les tarifications aux prestations
        $this->command->info('🔗 Liaison des tarifications aux prestations...');
        foreach ($prestations as $prestationId) {
            $tarifId = $tarifications[array_rand($tarifications)];
            DB::table('prestation_tarification')->insert([
                'prestation_id' => $prestationId,
                'tarification_id' => $tarifId,
                'status' => 'active',
                'type_tarif' => 'standard',
                'date_fin' => Carbon::now()->addYear(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
        $this->command->info('✅ Tarifications liées aux prestations');

        // 14. Sources de leads
        $this->command->info('🎯 Création des sources de leads...');
        $sourcesLeads = [];
        $sourcesData = [
            ['name' => 'Site Web', 'code' => 'WEB'],
            ['name' => 'Recommandation', 'code' => 'RECO'],
            ['name' => 'Publicité', 'code' => 'PUB'],
            ['name' => 'Réseaux sociaux', 'code' => 'SOCIAL'],
            ['name' => 'Salon/Événement', 'code' => 'EVENT'],
            ['name' => 'Cold Calling', 'code' => 'CALL'],
            ['name' => 'Email Marketing', 'code' => 'EMAIL'],
            ['name' => 'Partenaire', 'code' => 'PART'],
            ['name' => 'Autre', 'code' => 'OTHER'],
            ['name' => 'Prospection directe', 'code' => 'PROSP'],
        ];

        foreach ($sourcesData as $index => $source) {
            $sourcesLeads[] = DB::table('source_leads')->insertGetId([
                'code_source_lead_sys' => 'SRC' . str_pad($index + 1, 6, '0', STR_PAD_LEFT),
                'code_source_lead' => $source['code'],
                'name' => $source['name'],
                'slug' => strtolower(str_replace(' ', '-', $source['name'])),
                'description' => 'Source de lead - ' . $source['name'],
                'status' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
        $this->command->info('✅ ' . count($sourcesLeads) . ' sources de leads créées');

        // 15. Types d'activité
        $this->command->info('📅 Création des types d\'activité...');
        $typesActivites = [];
        $activitesData = [
            ['name' => 'Appel téléphonique', 'code' => 'CALL'],
            ['name' => 'Réunion', 'code' => 'MEET'],
            ['name' => 'Email', 'code' => 'EMAIL'],
            ['name' => 'Visite client', 'code' => 'VISIT'],
            ['name' => 'Démo produit', 'code' => 'DEMO'],
            ['name' => 'Formation', 'code' => 'TRAIN'],
            ['name' => 'Présentation', 'code' => 'PRES'],
            ['name' => 'Négociation', 'code' => 'NEGO'],
            ['name' => 'Signature contrat', 'code' => 'SIGN'],
            ['name' => 'Suivi', 'code' => 'FOLLOW'],
        ];

        foreach ($activitesData as $index => $activite) {
            $typesActivites[] = DB::table('type_activites_tiers')->insertGetId([
                'code_type_activite_tiers_sys' => 'TACT' . str_pad($index + 1, 6, '0', STR_PAD_LEFT),
                'code_type_activite_tiers' => $activite['code'],
                'name' => $activite['name'],
                'slug' => strtolower(str_replace(' ', '-', $activite['name'])),
                'description' => 'Type d\'activité - ' . $activite['name'],
                'status' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
        $this->command->info('✅ ' . count($typesActivites) . ' types d\'activité créés');

        // 16. Types de note
        $this->command->info('📝 Création des types de note...');
        $typesNotes = [];
        $notesData = [
            ['name' => 'Note générale', 'code' => 'GEN'],
            ['name' => 'Compte rendu', 'code' => 'CR'],
            ['name' => 'Remarque importante', 'code' => 'IMP'],
            ['name' => 'Action à faire', 'code' => 'TODO'],
            ['name' => 'Information client', 'code' => 'INFO'],
            ['name' => 'Problème signalé', 'code' => 'PROB'],
            ['name' => 'Solution proposée', 'code' => 'SOL'],
            ['name' => 'Feedback', 'code' => 'FEED'],
            ['name' => 'Réclamation', 'code' => 'REC'],
            ['name' => 'Compliment', 'code' => 'COMP'],
        ];

        foreach ($notesData as $index => $note) {
            $typesNotes[] = DB::table('type_note_tiers')->insertGetId([
                'code_type_note_tiers_sys' => 'TNOTE' . str_pad($index + 1, 6, '0', STR_PAD_LEFT),
                'code_type_note_tiers' => $note['code'],
                'name' => $note['name'],
                'slug' => strtolower(str_replace(' ', '-', $note['name'])),
                'description' => 'Type de note - ' . $note['name'],
                'status' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
        $this->command->info('✅ ' . count($typesNotes) . ' types de note créés');

        // 17. Types de relance
        $this->command->info('🔔 Création des types de relance...');
        $typesRelances = [];
        $relancesData = [
            ['name' => 'Email', 'code' => 'EMAIL'],
            ['name' => 'Téléphone', 'code' => 'PHONE'],
            ['name' => 'SMS', 'code' => 'SMS'],
            ['name' => 'Courrier', 'code' => 'MAIL'],
            ['name' => 'WhatsApp', 'code' => 'WHATS'],
            ['name' => 'Visite', 'code' => 'VISIT'],
            ['name' => 'Rappel automatique', 'code' => 'AUTO'],
            ['name' => 'Notification', 'code' => 'NOTIF'],
            ['name' => 'Réunion', 'code' => 'MEET'],
            ['name' => 'Autre', 'code' => 'OTHER'],
        ];

        foreach ($relancesData as $index => $relance) {
            $typesRelances[] = DB::table('type_relance_tiers')->insertGetId([
                'code_type_relance_tiers_sys' => 'TREL' . str_pad($index + 1, 6, '0', STR_PAD_LEFT),
                'code_type_relance_tiers' => $relance['code'],
                'name' => $relance['name'],
                'slug' => strtolower(str_replace(' ', '-', $relance['name'])),
                'description' => 'Type de relance - ' . $relance['name'],
                'status' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
        $this->command->info('✅ ' . count($typesRelances) . ' types de relance créés');

        // 18. Objets de relance
        $this->command->info('📋 Création des objets de relance...');
        $objetsRelances = [];
        $objetsData = [
            ['name' => 'Suivi de devis', 'description' => 'Relance pour le suivi d\'un devis envoyé'],
            ['name' => 'Facture impayée', 'description' => 'Relance de paiement pour facture échue'],
            ['name' => 'Renouvellement contrat', 'description' => 'Relance pour renouvellement de contrat'],
            ['name' => 'Rendez-vous confirmé', 'description' => 'Confirmation de rendez-vous'],
            ['name' => 'Information produit', 'description' => 'Partage d\'informations sur un produit'],
            ['name' => 'Satisfaction client', 'description' => 'Enquête de satisfaction'],
            ['name' => 'Nouvelle offre', 'description' => 'Présentation d\'une nouvelle offre commerciale'],
            ['name' => 'Mise à jour dossier', 'description' => 'Demande de mise à jour des informations'],
            ['name' => 'Réactivation compte', 'description' => 'Tentative de réactivation d\'un compte inactif'],
            ['name' => 'Relance générale', 'description' => 'Relance sans objet spécifique'],
        ];

        foreach ($objetsData as $objet) {
            $objetsRelances[] = DB::table('objet_relances')->insertGetId([
                'name' => $objet['name'],
                'description' => $objet['description'],
                'actif' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
        $this->command->info('✅ ' . count($objetsRelances) . ' objets de relance créés');

        // 19. Raisons de perte
        $this->command->info('❌ Création des raisons de perte...');
        $raisonsPertes = [];
        $pertesData = [
            ['name' => 'Prix trop élevé', 'description' => 'Le prospect trouve nos tarifs trop élevés'],
            ['name' => 'Concurrent choisi', 'description' => 'Le prospect a choisi un concurrent'],
            ['name' => 'Budget insuffisant', 'description' => 'Le prospect n\'a pas le budget nécessaire'],
            ['name' => 'Délai trop long', 'description' => 'Nos délais de livraison sont trop longs'],
            ['name' => 'Produit inadapté', 'description' => 'Notre offre ne correspond pas aux besoins'],
            ['name' => 'Projet annulé', 'description' => 'Le projet du prospect a été annulé'],
            ['name' => 'Mauvaise expérience passée', 'description' => 'Retour d\'expérience négatif antérieur'],
            ['name' => 'Manque de confiance', 'description' => 'Le prospect n\'a pas confiance'],
            ['name' => 'Contact perdu', 'description' => 'Impossible de recontacter le prospect'],
            ['name' => 'Autre raison', 'description' => 'Autre raison non spécifiée'],
        ];

        foreach ($pertesData as $perte) {
            $raisonsPertes[] = DB::table('raison_perte')->insertGetId([
                'name' => $perte['name'],
                'description' => $perte['description'],
                'actif' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
        $this->command->info('✅ ' . count($raisonsPertes) . ' raisons de perte créées');

        // 20. Raisons de gain
        $this->command->info('✅ Création des raisons de gain...');
        $raisonsGains = [];
        $gainsData = [
            ['name' => 'Meilleur prix', 'description' => 'Notre offre était la plus compétitive'],
            ['name' => 'Qualité produit', 'description' => 'Qualité supérieure de nos produits'],
            ['name' => 'Service client', 'description' => 'Excellence du service client'],
            ['name' => 'Délai de livraison', 'description' => 'Délais de livraison plus courts'],
            ['name' => 'Recommandation', 'description' => 'Client recommandé par un tiers'],
            ['name' => 'Expérience positive passée', 'description' => 'Bonne expérience antérieure'],
            ['name' => 'Innovation', 'description' => 'Solution innovante proposée'],
            ['name' => 'Proximité géographique', 'description' => 'Proximité avec le client'],
            ['name' => 'Offre personnalisée', 'description' => 'Solution sur mesure adaptée'],
            ['name' => 'Relation de confiance', 'description' => 'Confiance établie avec le client'],
        ];

        foreach ($gainsData as $gain) {
            $raisonsGains[] = DB::table('raison_gagne')->insertGetId([
                'name' => $gain['name'],
                'description' => $gain['description'],
                'actif' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
        $this->command->info('✅ ' . count($raisonsGains) . ' raisons de gain créées');

        $this->command->info('');
        $this->command->info('🎉 ============================================');
        $this->command->info('🎉 SEEDING TERMINÉ AVEC SUCCÈS !');
        $this->command->info('🎉 ============================================');
        $this->command->info('');
        $this->command->info('📊 Résumé des données créées :');
        $this->command->info('   • ' . count($categoriesPlanComptable) . ' catégories plan comptable');
        $this->command->info('   • ' . count($plansComptables) . ' comptes du plan comptable');
        $this->command->info('   • ' . count($typesTaxes) . ' types de taxe');
        $this->command->info('   • ' . (count($entreprises) * 3) . ' taxes');
        $this->command->info('   • ' . count($entreprises) . ' entreprises');
        $this->command->info('   • ' . count($articlesData) . ' articles');
        $this->command->info('   • ' . count($servicesData) . ' services');
        $this->command->info('   • ' . count($tarifications) . ' tarifications');
        $this->command->info('   • ' . count($sourcesLeads) . ' sources de leads');
        $this->command->info('   • ' . count($typesActivites) . ' types d\'activité');
        $this->command->info('   • ' . count($typesNotes) . ' types de note');
        $this->command->info('   • ' . count($typesRelances) . ' types de relance');
        $this->command->info('   • ' . count($objetsRelances) . ' objets de relance');
        $this->command->info('   • ' . count($raisonsPertes) . ' raisons de perte');
        $this->command->info('   • ' . count($raisonsGains) . ' raisons de gain');
        $this->command->info('');
    }
}
