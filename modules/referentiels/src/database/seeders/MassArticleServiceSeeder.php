<?php

namespace Asnec\Referentiels\Database\Seeders;

use Asnec\Comptabilite\App\Models\Article;
use Asnec\Referentiels\App\Models\Service;
use Asnec\Referentiels\App\Models\CategoryBienService;
use Asnec\Referentiels\App\Models\Prestation;
use Asnec\Referentiels\App\Models\Tarification;
use Asnec\Referentiels\App\Models\VersionTarification;
use Asnec\Raa\App\Models\PrestationTarification;
use Asnec\Users\App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class MassArticleServiceSeeder extends Seeder
{
    protected $articlesCount = 50;
    protected $servicesCount = 30;
    protected $createTarifications = true;
    protected $batchSize = 50;
    protected $command;

    /**
     * Définir la commande pour afficher les informations
     */
    public function setCommand($command): void
    {
        $this->command = $command;
    }

    /**
     * Définir les compteurs
     */
    public function setCounts($articlesCount, $servicesCount): void
    {
        $this->articlesCount = $articlesCount;
        $this->servicesCount = $servicesCount;
    }

    /**
     * Définir si on crée les tarifications
     */
    public function setCreateTarifications($create): void
    {
        $this->createTarifications = $create;
    }

    /**
     * Définir la taille des lots
     */
    public function setBatchSize($batchSize): void
    {
        $this->batchSize = $batchSize;
    }

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->command->info("🚀 Début de la génération des articles et services...");

        // Vérifications préalables
        $this->performPreChecks();

        try {
            DB::beginTransaction();

            // Récupérer ou créer une version de tarification
            $versionTarification = null;
            if ($this->createTarifications) {
                $versionTarification = $this->getOrCreateVersionTarification();
            }

            // 1. Générer les articles
            if ($this->articlesCount > 0) {
                $this->command->info("\n📦 Génération de {$this->articlesCount} articles...");
                $this->generateArticles($versionTarification);
            }

            // 2. Générer les services
            if ($this->servicesCount > 0) {
                $this->command->info("\n🔧 Génération de {$this->servicesCount} services...");
                $this->generateServices($versionTarification);
            }

            DB::commit();

            $this->command->newLine();
            $this->command->info('✅ Génération terminée avec succès !');

            // Afficher les statistiques
            $this->displayStatistics();

        } catch (\Exception $e) {
            DB::rollBack();

            $this->command->newLine();
            $this->command->error('❌ Erreur lors de la génération: ' . $e->getMessage());

            Log::channel('asnec-health')->error('Erreur lors de la génération des articles et services', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            throw $e;
        }
    }

    /**
     * Effectuer les vérifications préalables
     */
    private function performPreChecks(): void
    {
        $this->command->info('🔍 Vérifications préalables...');

        // Vérifier les utilisateurs
        $usersCount = User::count();
        if ($usersCount === 0) {
            $this->command->error('❌ Aucun utilisateur trouvé. Veuillez d\'abord créer des utilisateurs.');
            exit(1);
        }
        $this->command->info("   ✅ {$usersCount} utilisateurs trouvés");

        // Vérifier les catégories de biens/services
        $categoriesCount = CategoryBienService::count();
        if ($categoriesCount === 0) {
            $this->command->warn('   ⚠️  Aucune catégorie de biens/services trouvée. Création automatique...');
            $this->createDefaultCategories();
            $categoriesCount = CategoryBienService::count();
        }
        $this->command->info("   ✅ {$categoriesCount} catégories de biens/services trouvées");

        // Vérifier la connexion à la base de données
        try {
            DB::connection()->getPdo();
            $this->command->info('   ✅ Connexion à la base de données OK');
        } catch (\Exception $e) {
            $this->command->error('❌ Erreur de connexion à la base de données: ' . $e->getMessage());
            exit(1);
        }

        $this->command->info('✅ Toutes les vérifications sont passées !');
        $this->command->newLine();
    }

    /**
     * Récupérer ou créer une version de tarification active
     */
    private function getOrCreateVersionTarification(): VersionTarification
    {
        $version = VersionTarification::where('date_debut', '<=', now())
            ->where(function ($query) {
                $query->whereNull('date_fin')
                    ->orWhere('date_fin', '>=', now());
            })
            ->first();

        if (!$version) {
            $version = VersionTarification::create([
                'version' => 'V1.0 - Tarification Générée',
                'date_debut' => now(),
                'date_fin' => null,
            ]);
            $this->command->info("   ✅ Version de tarification créée: {$version->version}");
        } else {
            $this->command->info("   ✅ Utilisation de la version: {$version->version}");
        }

        return $version;
    }

    /**
     * Générer les articles
     */
    private function generateArticles(?VersionTarification $versionTarification): void
    {
        $progressBar = $this->command->getOutput()->createProgressBar($this->articlesCount);

        $createdBy = User::inRandomOrder()->first()->id;
        $categories = CategoryBienService::all();

        $articlesData = $this->getArticlesData();

        $startIndex = Article::count() + 1;

        for ($i = 0; $i < $this->articlesCount; $i++) {
            $articleData = $articlesData[$i % count($articlesData)];
            $category = $categories->random();
            $uniqueIndex = $startIndex + $i;

            // Générer les prix
            $prixVente = rand($articleData['price_range']['min'], $articleData['price_range']['max']);
            $prixAchat = rand((int)($prixVente * 0.6), (int)($prixVente * 0.85)); // Prix d'achat entre 60% et 85% du prix de vente
            
            // Générer une description longue
            $descriptionLongue = $this->generateLongDescription($articleData['name'], $articleData['description'], $articleData);

            // Créer la prestation de type BIEN (Article)
            $prestation = Prestation::create([
                'name' => $articleData['name'] . ' #' . $uniqueIndex,
                'type' => 'BIEN',
                'tag' => $this->getTagForArticle($articleData['name']),
                'categories_bien_service_id' => $category->id,
                'is_active' => true,
                'destine_vente' => $articleData['destine_vente'],
                'acompte_autorise' => true,
                'prix' => $prixVente,
                'prix_achat' => $prixAchat,
                'description' => $descriptionLongue,
            ]);

            // Créer l'article
            $article = Article::create([
                'code_article' => 'ART-' . str_pad($uniqueIndex, 5, '0', STR_PAD_LEFT),
                'designation' => $articleData['name'] . ' #' . $uniqueIndex,
                'designation_commerciale' => $articleData['designation_commerciale'],
                'modele' => $articleData['modele'],
                'marque' => $articleData['marque'],
                'conditionnement' => $articleData['conditionnement'],
                'description' => $articleData['description'],
                'prestation_id' => $prestation->id,
                'categories_bien_service_id' => $category->id,
                'destine_vente' => $articleData['destine_vente'],
                'perissable' => $articleData['perissable'],
                'acompte_autorise' => true,
                'stock_minimum' => rand(5, 50),
                'unite_mesure' => $articleData['unite_mesure'],
                'is_active' => true,
                'created_by' => $createdBy,
            ]);

            // Créer la tarification
            if ($this->createTarifications && $versionTarification) {
                $this->createTarificationForPrestation($prestation, $versionTarification, $articleData['price_range']);
            }

            $progressBar->advance();
        }

        $progressBar->finish();
        $this->command->newLine();
    }

    /**
     * Générer les services
     */
    private function generateServices(?VersionTarification $versionTarification): void
    {
        $progressBar = $this->command->getOutput()->createProgressBar($this->servicesCount);

        $createdBy = User::inRandomOrder()->first()->id;
        $categories = CategoryBienService::all();

        $servicesData = $this->getServicesData();

        $startIndex = Service::count() + 1;

        for ($i = 0; $i < $this->servicesCount; $i++) {
            $serviceData = $servicesData[$i % count($servicesData)];
            $category = $categories->random();
            $uniqueIndex = $startIndex + $i;

            // Générer les prix
            $prixVente = $serviceData['is_free'] ? 0 : rand($serviceData['price_range']['min'], $serviceData['price_range']['max']);
            $prixAchat = null; // Les services n'ont généralement pas de prix d'achat
            
            // Générer une description longue
            $descriptionLongue = $this->generateLongDescriptionForService($serviceData['name'], $serviceData['description']);

            // Créer la prestation de type SERVICE
            $prestation = Prestation::create([
                'name' => $serviceData['name'] . ' #' . $uniqueIndex,
                'type' => 'SERVICE',
                'tag' => $this->getRealisticServiceTag($serviceData['name']),
                'categories_bien_service_id' => $category->id,
                'is_active' => true,
                'destine_vente' => $serviceData['destine_vente'],
                'acompte_autorise' => true,
                'prix' => $prixVente,
                'prix_achat' => $prixAchat,
                'description' => $descriptionLongue,
            ]);

            // Créer le service
            $service = Service::create([
                'code_service' => 'SRV-' . str_pad($uniqueIndex, 5, '0', STR_PAD_LEFT),
                'designation' => $serviceData['name'] . ' #' . $uniqueIndex,
                'description' => $serviceData['description'],
                'categories_bien_service_id' => $category->id,
                'destine_vente' => $serviceData['destine_vente'],
                'acompte_autorise' => true,
                'is_active' => true,
                'is_free' => $serviceData['is_free'],
                'prestation_id' => $prestation->id,
                'created_by' => $createdBy,
            ]);

            // Créer la tarification (sauf si c'est gratuit)
            if ($this->createTarifications && $versionTarification && !$serviceData['is_free']) {
                $this->createTarificationForPrestation($prestation, $versionTarification, $serviceData['price_range']);
            }

            $progressBar->advance();
        }

        $progressBar->finish();
        $this->command->newLine();
    }

    /**
     * Créer une tarification pour une prestation
     */
    private function createTarificationForPrestation(Prestation $prestation, VersionTarification $versionTarification, array $priceRange): void
    {
        $price = rand($priceRange['min'], $priceRange['max']);

        // Créer la tarification
        $tarification = Tarification::create([
            'version_tarification_id' => $versionTarification->id,
            'price' => $price,
            'comments' => 'Tarification générée automatiquement',
        ]);

        // Lier la tarification à la prestation
        PrestationTarification::create([
            'prestation_id' => $prestation->id,
            'tarification_id' => $tarification->id,
            'status' => 'active',
            'type_tarif' => 'standard',
            'date_fin' => now()->addYears(2),
        ]);
    }

    /**
     * Obtenir les données des articles
     */
    private function getArticlesData(): array
    {
        return [
            [
                'name' => 'Paracétamol 500mg',
                'designation_commerciale' => 'Doliprane',
                'modele' => null,
                'marque' => 'Sanofi',
                'conditionnement' => 20,
                'description' => 'Comprimé antalgique et antipyrétique',
                'destine_vente' => true,
                'perissable' => false,
                'unite_mesure' => 'BOITE',
                'price_range' => ['min' => 500, 'max' => 2000],
            ],
            [
                'name' => 'Amoxicilline 1g',
                'designation_commerciale' => 'Clamoxyl',
                'modele' => null,
                'marque' => 'GSK',
                'conditionnement' => 12,
                'description' => 'Antibiotique à large spectre',
                'destine_vente' => true,
                'perissable' => false,
                'unite_mesure' => 'BOITE',
                'price_range' => ['min' => 3000, 'max' => 8000],
            ],
            [
                'name' => 'Sérum physiologique',
                'designation_commerciale' => 'Sérum physiologique 9‰',
                'modele' => '500ml',
                'marque' => 'Fresenius',
                'conditionnement' => 20,
                'description' => 'Solution saline stérile',
                'destine_vente' => true,
                'perissable' => true,
                'unite_mesure' => 'FLACON',
                'price_range' => ['min' => 1000, 'max' => 3000],
            ],
            [
                'name' => 'Compresse stérile',
                'designation_commerciale' => 'Compresse 10x10cm',
                'modele' => '10x10cm',
                'marque' => 'Urgo',
                'conditionnement' => 100,
                'description' => 'Compresse de gaze stérile',
                'destine_vente' => true,
                'perissable' => false,
                'unite_mesure' => 'BOITE',
                'price_range' => ['min' => 2000, 'max' => 5000],
            ],
            [
                'name' => 'Seringue 5ml',
                'designation_commerciale' => 'Seringue jetable',
                'modele' => '5ml',
                'marque' => 'Terumo',
                'conditionnement' => 100,
                'description' => 'Seringue stérile à usage unique',
                'destine_vente' => true,
                'perissable' => false,
                'unite_mesure' => 'PIECE',
                'price_range' => ['min' => 100, 'max' => 500],
            ],
            [
                'name' => 'Gants d\'examen',
                'designation_commerciale' => 'Gants latex',
                'modele' => 'Taille M',
                'marque' => 'Sempermed',
                'conditionnement' => 100,
                'description' => 'Gants d\'examen latex non stériles',
                'destine_vente' => true,
                'perissable' => false,
                'unite_mesure' => 'BOITE',
                'price_range' => ['min' => 3000, 'max' => 7000],
            ],
            [
                'name' => 'Masque chirurgical',
                'designation_commerciale' => 'Masque 3 plis',
                'modele' => 'Type II',
                'marque' => '3M',
                'conditionnement' => 50,
                'description' => 'Masque chirurgical jetable',
                'destine_vente' => true,
                'perissable' => false,
                'unite_mesure' => 'BOITE',
                'price_range' => ['min' => 2000, 'max' => 5000],
            ],
            [
                'name' => 'Alcool 70°',
                'designation_commerciale' => 'Alcool médical',
                'modele' => '1L',
                'marque' => 'Cooper',
                'conditionnement' => 12,
                'description' => 'Solution antiseptique',
                'destine_vente' => true,
                'perissable' => false,
                'unite_mesure' => 'FLACON',
                'price_range' => ['min' => 1500, 'max' => 4000],
            ],
        ];
    }

    /**
     * Obtenir les données des services
     */
    private function getServicesData(): array
    {
        return [
            [
                'name' => 'Consultation générale',
                'description' => 'Consultation médicale générale',
                'destine_vente' => true,
                'is_free' => false,
                'price_range' => ['min' => 5000, 'max' => 15000],
            ],
            [
                'name' => 'Consultation spécialisée',
                'description' => 'Consultation médicale spécialisée',
                'destine_vente' => true,
                'is_free' => false,
                'price_range' => ['min' => 10000, 'max' => 30000],
            ],
            [
                'name' => 'Pansement simple',
                'description' => 'Réfection de pansement simple',
                'destine_vente' => true,
                'is_free' => false,
                'price_range' => ['min' => 2000, 'max' => 5000],
            ],
            [
                'name' => 'Injection intramusculaire',
                'description' => 'Administration d\'injection IM',
                'destine_vente' => true,
                'is_free' => false,
                'price_range' => ['min' => 1000, 'max' => 3000],
            ],
            [
                'name' => 'Prise de tension',
                'description' => 'Mesure de la tension artérielle',
                'destine_vente' => false,
                'is_free' => true,
                'price_range' => ['min' => 0, 'max' => 0],
            ],
            [
                'name' => 'Électrocardiogramme',
                'description' => 'ECG - Examen cardiaque',
                'destine_vente' => true,
                'is_free' => false,
                'price_range' => ['min' => 8000, 'max' => 20000],
            ],
            [
                'name' => 'Radiographie thoracique',
                'description' => 'Radio du thorax',
                'destine_vente' => true,
                'is_free' => false,
                'price_range' => ['min' => 15000, 'max' => 35000],
            ],
            [
                'name' => 'Échographie abdominale',
                'description' => 'Échographie de l\'abdomen',
                'destine_vente' => true,
                'is_free' => false,
                'price_range' => ['min' => 20000, 'max' => 45000],
            ],
            [
                'name' => 'Prise de sang',
                'description' => 'Prélèvement sanguin',
                'destine_vente' => true,
                'is_free' => false,
                'price_range' => ['min' => 2000, 'max' => 5000],
            ],
            [
                'name' => 'Suture simple',
                'description' => 'Suture de plaie simple',
                'destine_vente' => true,
                'is_free' => false,
                'price_range' => ['min' => 5000, 'max' => 15000],
            ],
            [
                'name' => 'Vaccination',
                'description' => 'Administration de vaccin',
                'destine_vente' => true,
                'is_free' => false,
                'price_range' => ['min' => 3000, 'max' => 8000],
            ],
            [
                'name' => 'Perfusion intraveineuse',
                'description' => 'Pose de perfusion IV',
                'destine_vente' => true,
                'is_free' => false,
                'price_range' => ['min' => 4000, 'max' => 10000],
            ],
            [
                'name' => 'Bandage compressif',
                'description' => 'Pose de bandage compressif',
                'destine_vente' => true,
                'is_free' => false,
                'price_range' => ['min' => 2000, 'max' => 5000],
            ],
            [
                'name' => 'Désinfection de plaie',
                'description' => 'Nettoyage et désinfection de plaie',
                'destine_vente' => true,
                'is_free' => false,
                'price_range' => ['min' => 1500, 'max' => 4000],
            ],
            [
                'name' => 'Scanner cérébral',
                'description' => 'Tomodensitométrie du cerveau',
                'destine_vente' => true,
                'is_free' => false,
                'price_range' => ['min' => 50000, 'max' => 100000],
            ],
            [
                'name' => 'IRM articulaire',
                'description' => 'Imagerie par résonance magnétique articulaire',
                'destine_vente' => true,
                'is_free' => false,
                'price_range' => ['min' => 60000, 'max' => 120000],
            ],
            [
                'name' => 'Analyse sanguine complète',
                'description' => 'Bilan biologique complet',
                'destine_vente' => true,
                'is_free' => false,
                'price_range' => ['min' => 8000, 'max' => 20000],
            ],
            [
                'name' => 'Examen clinique',
                'description' => 'Examen physique complet',
                'destine_vente' => true,
                'is_free' => false,
                'price_range' => ['min' => 3000, 'max' => 8000],
            ],
            [
                'name' => 'Visite de contrôle',
                'description' => 'Rendez-vous de suivi médical',
                'destine_vente' => true,
                'is_free' => false,
                'price_range' => ['min' => 2000, 'max' => 6000],
            ],
            [
                'name' => 'Prescription médicamenteuse',
                'description' => 'Établissement d\'ordonnance',
                'destine_vente' => true,
                'is_free' => false,
                'price_range' => ['min' => 1000, 'max' => 3000],
            ],
            [
                'name' => 'Traitement antibiotique',
                'description' => 'Administration d\'antibiotiques',
                'destine_vente' => true,
                'is_free' => false,
                'price_range' => ['min' => 5000, 'max' => 15000],
            ],
        ];
    }

    /**
     * Déterminer le tag pour un article selon son nom
     */
    private function getTagForArticle(string $articleName): string
    {
        $articleNameLower = strtolower($articleName);

        if (str_contains($articleNameLower, 'paracétamol') ||
            str_contains($articleNameLower, 'amoxicilline') ||
            str_contains($articleNameLower, 'médicament')) {
            return 'INTRANT';
        }

        if (str_contains($articleNameLower, 'seringue') ||
            str_contains($articleNameLower, 'compresse') ||
            str_contains($articleNameLower, 'gant') ||
            str_contains($articleNameLower, 'masque') ||
            str_contains($articleNameLower, 'alcool') ||
            str_contains($articleNameLower, 'sérum')) {
            return 'CONSOMMABLE';
        }

        return 'ARTICLE';
    }

    /**
     * Obtenir un tag réaliste pour un service basé sur son nom
     */
    private function getRealisticServiceTag(string $serviceName): string
    {
        $serviceNameLower = strtolower($serviceName);
        
        // Définir les mots-clés pour chaque type de tag
        $tagKeywords = [
            'SOIN' => ['pansement', 'injection', 'suture', 'prise de sang', 'perfusion', 'soin', 'traitement', 'piqure', 'vaccin', 'bandage', 'désinfection'],
            'EXAMEN' => ['radiographie', 'échographie', 'électrocardiogramme', 'ecg', 'scanner', 'irm', 'examen', 'analyse', 'bilan', 'radio', 'imagerie'],
            'CONSULTATION' => ['consultation', 'visite', 'rendez-vous', 'rdv', 'examen clinique', 'diagnostic'],
            'INTRANT' => ['médicament', 'pharmacie', 'prescription', 'ordonnance', 'traitement médicamenteux'],
            'PRESTATION' => ['prestation', 'service', 'acte', 'intervention']
        ];
        
        // Vérifier chaque tag et ses mots-clés
        foreach ($tagKeywords as $tag => $keywords) {
            foreach ($keywords as $keyword) {
                if (str_contains($serviceNameLower, $keyword)) {
                    return $tag;
                }
            }
        }
        
        // Si aucun mot-clé n'est trouvé, choisir aléatoirement parmi les tags appropriés pour les services médicaux
        $appropriateTags = ['SOIN', 'EXAMEN', 'CONSULTATION', 'PRESTATION'];
        return $appropriateTags[array_rand($appropriateTags)];
    }

    /**
     * Déterminer le tag pour un service selon son nom
     */
    private function getTagForService(string $serviceName): string
    {
        $serviceNameLower = strtolower($serviceName);

        if (str_contains($serviceNameLower, 'consultation')) {
            return 'CONSULTATION';
        }

        if (str_contains($serviceNameLower, 'radiographie') ||
            str_contains($serviceNameLower, 'échographie') ||
            str_contains($serviceNameLower, 'électrocardiogramme') ||
            str_contains($serviceNameLower, 'ecg') ||
            str_contains($serviceNameLower, 'scanner') ||
            str_contains($serviceNameLower, 'irm')) {
            return 'EXAMEN';
        }

        if (str_contains($serviceNameLower, 'pansement') ||
            str_contains($serviceNameLower, 'injection') ||
            str_contains($serviceNameLower, 'suture') ||
            str_contains($serviceNameLower, 'prise de sang') ||
            str_contains($serviceNameLower, 'perfusion')) {
            return 'SOIN';
        }

        return 'PRESTATION';
    }

    /**
     * Créer les catégories par défaut
     */
    private function createDefaultCategories(): void
    {
        $createdBy = User::inRandomOrder()->first()->id;

        $categories = [
            ['libelle' => 'Médicaments', 'actif' => true],
            ['libelle' => 'Consommables médicaux', 'actif' => true],
            ['libelle' => 'Matériel médical', 'actif' => true],
            ['libelle' => 'Examens biologiques', 'actif' => true],
            ['libelle' => 'Imagerie médicale', 'actif' => true],
            ['libelle' => 'Consultations', 'actif' => true],
            ['libelle' => 'Soins infirmiers', 'actif' => true],
            ['libelle' => 'Actes chirurgicaux', 'actif' => true],
        ];

        foreach ($categories as $category) {
            CategoryBienService::create([
                'libelle' => $category['libelle'],
                'actif' => $category['actif'],
                'created_by' => $createdBy,
            ]);
        }

        $this->command->info('   ✅ ' . count($categories) . ' catégories créées automatiquement');
    }

    /**
     * Afficher les statistiques de génération
     */
    private function displayStatistics(): void
    {
        $this->command->newLine();
        $this->command->info('📊 Statistiques de génération:');

        // Statistiques des articles
        $totalArticles = Article::count();
        $articlesActifs = Article::where('is_active', true)->count();
        $articlesPerissables = Article::where('perissable', true)->count();
        $articlesVente = Article::where('destine_vente', true)->count();

        $this->command->line("   • Articles:");
        $this->command->line("     - Total: {$totalArticles}");
        $this->command->line("     - Actifs: {$articlesActifs}");
        $this->command->line("     - Périssables: {$articlesPerissables}");
        $this->command->line("     - Destinés à la vente: {$articlesVente}");

        // Statistiques des services
        $totalServices = Service::count();
        $servicesActifs = Service::where('is_active', true)->count();
        $servicesGratuits = Service::where('is_free', true)->count();
        $servicesVente = Service::where('destine_vente', true)->count();

        $this->command->line("   • Services:");
        $this->command->line("     - Total: {$totalServices}");
        $this->command->line("     - Actifs: {$servicesActifs}");
        $this->command->line("     - Gratuits: {$servicesGratuits}");
        $this->command->line("     - Destinés à la vente: {$servicesVente}");

        // Statistiques des tarifications
        if ($this->createTarifications) {
            $totalTarifications = Tarification::count();
            $prixMoyen = Tarification::avg('price');
            $prixMin = Tarification::min('price');
            $prixMax = Tarification::max('price');

            $this->command->line("   • Tarifications:");
            $this->command->line("     - Total: {$totalTarifications}");
            $this->command->line("     - Prix moyen: " . number_format($prixMoyen, 0, ',', ' ') . " FCFA");
            $this->command->line("     - Prix minimum: " . number_format($prixMin, 0, ',', ' ') . " FCFA");
            $this->command->line("     - Prix maximum: " . number_format($prixMax, 0, ',', ' ') . " FCFA");
        }

        // Total global
        $totalPrestations = Prestation::count();
        $this->command->newLine();
        $this->command->info("   🎯 Total prestations créées: {$totalPrestations}");
    }

    /**
     * Génère une description longue pour un article
     */
    private function generateLongDescription(string $name, string $shortDescription, array $articleData): string
    {
        $description = $shortDescription . "\n\n";
        
        // Ajouter des détails selon le type d'article
        if (isset($articleData['marque']) && $articleData['marque']) {
            $description .= "Marque : " . $articleData['marque'] . ".\n";
        }
        
        if (isset($articleData['modele']) && $articleData['modele']) {
            $description .= "Modèle : " . $articleData['modele'] . ".\n";
        }
        
        if (isset($articleData['conditionnement']) && $articleData['conditionnement']) {
            $description .= "Conditionnement : " . $articleData['conditionnement'] . " unités.\n";
        }
        
        if (isset($articleData['unite_mesure']) && $articleData['unite_mesure']) {
            $description .= "Unité de mesure : " . $articleData['unite_mesure'] . ".\n";
        }
        
        // Ajouter des informations complémentaires selon le type
        $nameLower = strtolower($name);
        
        if (str_contains($nameLower, 'médicament') || str_contains($nameLower, 'paracétamol') || str_contains($nameLower, 'amoxicilline')) {
            $description .= "\nCe produit pharmaceutique est destiné à un usage médical professionnel. ";
            $description .= "Il est important de respecter les prescriptions médicales et les dosages recommandés. ";
            $description .= "Conserver dans un endroit frais et sec, à l'abri de la lumière et hors de portée des enfants. ";
            $description .= "Vérifier la date de péremption avant utilisation. En cas de doute, consulter un professionnel de santé.";
        } elseif (str_contains($nameLower, 'stérile') || str_contains($nameLower, 'seringue') || str_contains($nameLower, 'compresse') || str_contains($nameLower, 'gant')) {
            $description .= "\nProduit à usage unique, conforme aux normes de stérilité en vigueur. ";
            $description .= "Emballage individuel scellé. Utilisation unique pour éviter tout risque de contamination. ";
            $description .= "Disposer selon les normes environnementales applicables après utilisation.";
        } elseif (str_contains($nameLower, 'sérum') || str_contains($nameLower, 'alcool')) {
            $description .= "\nSolution pharmaceutique de qualité médicale. ";
            $description .= "Conserver dans son emballage d'origine, à température ambiante. ";
            $description .= "Ne pas utiliser si l'emballage est endommagé ou si le produit présente une apparence anormale.";
        } else {
            $description .= "\nProduit médical professionnel répondant aux normes de qualité en vigueur. ";
            $description .= "Consulter la documentation technique pour toute information complémentaire sur l'utilisation, ";
            $description .= "la conservation et les précautions d'emploi.";
        }
        
        return trim($description);
    }

    /**
     * Génère une description longue pour un service
     */
    private function generateLongDescriptionForService(string $name, string $shortDescription): string
    {
        $description = $shortDescription . "\n\n";
        
        $nameLower = strtolower($name);
        
        // Ajouter des détails selon le type de service
        if (str_contains($nameLower, 'consultation')) {
            $description .= "Cette consultation médicale comprend l'anamnèse du patient, l'examen clinique complet ";
            $description .= "et l'établissement d'un diagnostic avec prescription thérapeutique si nécessaire. ";
            $description .= "La durée moyenne d'une consultation est d'environ 15 à 30 minutes. ";
            $description .= "Rendez-vous recommandé, présentation d'une pièce d'identité et du carnet de santé si disponible.";
        } elseif (str_contains($nameLower, 'radiographie') || str_contains($nameLower, 'échographie') || str_contains($nameLower, 'scanner') || str_contains($nameLower, 'irm')) {
            $description .= "Examen d'imagerie médicale réalisé par un technicien qualifié utilisant un équipement de dernière génération. ";
            $description .= "Les résultats sont interprétés par un radiologue expérimenté. ";
            $description .= "Durée de l'examen : variable selon le type (15 à 45 minutes). ";
            $description .= "Préparation spécifique peut être requise selon l'examen (jeûne, injection de contraste, etc.). ";
            $description .= "Les résultats sont généralement disponibles sous 24 à 48 heures.";
        } elseif (str_contains($nameLower, 'injection') || str_contains($nameLower, 'perfusion') || str_contains($nameLower, 'pansement') || str_contains($nameLower, 'suture')) {
            $description .= "Acte de soin réalisé par un professionnel de santé qualifié dans le respect des règles d'hygiène et d'asepsie. ";
            $description .= "Matériel stérile à usage unique. ";
            $description .= "Suivi post-intervention recommandé selon la nature de l'acte. ";
            $description .= "Durée de l'intervention : variable selon la complexité (10 à 30 minutes).";
        } elseif (str_contains($nameLower, 'analyse') || str_contains($nameLower, 'prise de sang')) {
            $description .= "Prestation de biologie médicale réalisée par un technicien de laboratoire qualifié. ";
            $description .= "Prélèvement effectué dans le respect des normes d'hygiène. ";
            $description .= "Les échantillons sont analysés dans un laboratoire certifié. ";
            $description .= "Les résultats sont généralement disponibles sous 24 à 72 heures selon le type d'analyse. ";
            $description .= "Conditions de prélèvement spécifiques peuvent s'appliquer (jeûne, heure, etc.).";
        } elseif (str_contains($nameLower, 'vaccination')) {
            $description .= "Administration d'un vaccin par un professionnel de santé autorisé. ";
            $description .= "Vaccin conservé selon la chaîne du froid. ";
            $description .= "Information pré-vaccinale fournie au patient sur les effets secondaires possibles. ";
            $description .= "Carnet de vaccination mis à jour. ";
            $description .= "Surveillance post-vaccinale recommandée pendant 15 à 30 minutes.";
        } else {
            $description .= "Prestation médicale professionnelle réalisée par un personnel qualifié. ";
            $description .= "Respect des protocoles médicaux en vigueur et des normes de qualité. ";
            $description .= "Durée et modalités spécifiques selon la nature de la prestation. ";
            $description .= "Documentation médicale fournie selon les besoins.";
        }
        
        return trim($description);
    }
}
