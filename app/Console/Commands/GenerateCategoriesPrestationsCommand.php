<?php

namespace App\Console\Commands;

use Asnec\Referentiels\App\Models\CategoriePrestation;
use Asnec\Referentiels\App\Models\CategoryBienService;
use Asnec\Referentiels\App\Models\Prestation;
use Asnec\Comptabilite\App\Models\Article;
use Asnec\Referentiels\App\Models\Service;
use Asnec\Referentiels\App\Models\VersionTarification;
use Asnec\Referentiels\App\Models\Tarification;
use Asnec\Users\App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class GenerateCategoriesPrestationsCommand extends Command
{
    private const PRESTATION_TARIFICATION_MODEL = 'Asnec\\Raa\\App\\Models\\PrestationTarification';

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'categories-prestations:generate
                            {--categories=20 : Nombre de catégories prestations à générer}
                            {--categories-biens=50 : Nombre de catégories biens/services à générer}
                            {--prestations=200 : Nombre de prestations à générer}
                            {--with-tarifications : Générer automatiquement les tarifications pour les prestations}
                            {--force : Forcer la génération même si des données existent déjà}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Générer des catégories prestations, catégories biens/services, prestations et tarifications de test';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $nbCategories = (int) $this->option('categories');
        $nbCategoriesBiens = (int) $this->option('categories-biens');
        $nbPrestations = (int) $this->option('prestations');
        $withTarifications = $this->option('with-tarifications');
        $supportsPrestationTarifications = class_exists(self::PRESTATION_TARIFICATION_MODEL);

        if ($withTarifications && !$supportsPrestationTarifications) {
            $this->warn('Le module de liaison prestation-tarification est indisponible. La generation des liaisons sera ignoree.');
        }

        $withTarifications = $withTarifications && $supportsPrestationTarifications;
        $force = $this->option('force');

        // Vérifier si des données existent déjà
        $existingCategories = CategoriePrestation::count();
        $existingCategoriesBiens = CategoryBienService::count();
        $existingPrestations = Prestation::count();
        $existingArticles = Article::count();
        $existingServices = Service::count();
        $existingVersions = VersionTarification::count();
        $existingTarifications = Tarification::count();
        $existingPrestationTarifications = $supportsPrestationTarifications
            ? self::PRESTATION_TARIFICATION_MODEL::count()
            : 0;

        if (($existingCategories > 0 || $existingCategoriesBiens > 0 || $existingPrestations > 0 || $existingArticles > 0 || $existingServices > 0 || $existingVersions > 0 || $existingTarifications > 0 || $existingPrestationTarifications > 0) && !$force) {
            $this->info("Données existantes trouvées :");
            $this->info("- Catégories prestations : {$existingCategories}");
            $this->info("- Catégories biens/services : {$existingCategoriesBiens}");
            $this->info("- Prestations : {$existingPrestations}");
            $this->info("- Articles : {$existingArticles}");
            $this->info("- Services : {$existingServices}");
            if ($withTarifications) {
                $this->info("- Versions tarifications : {$existingVersions}");
                $this->info("- Tarifications : {$existingTarifications}");
                $this->info("- Prestation-Tarifications : {$existingPrestationTarifications}");
            }

            if (!$this->confirm("Voulez-vous continuer et ajouter de nouvelles données ?")) {
                $this->info('Génération annulée.');
                return 0;
            }
        }

        $this->info("🚀 Début de la génération des données...");
        $this->info("📋 Catégories prestations : {$nbCategories}");
        $this->info("🏷️ Catégories biens/services : {$nbCategoriesBiens}");
        $this->info("💊 Prestations : {$nbPrestations}");
        if ($withTarifications) {
            $this->info("💰 Tarifications : Activées (3 versions automatiques)");
        }

        // Vérifications préalables
        $this->performPreChecks();

        try {
            DB::beginTransaction();

            // 1. Générer les catégories prestations
            $this->info("\n📋 Génération des catégories prestations...");
            $categories = $this->generateCategoriesPrestations($nbCategories);

            // 2. Générer les catégories biens/services
            $this->info("🏷️ Génération des catégories biens/services...");
            $categoriesBiens = $this->generateCategoriesBiensServices($nbCategoriesBiens);

            // 3. Générer les prestations
            $this->info("💊 Génération des prestations...");
            $prestations = $this->generatePrestations($nbPrestations);

            // 4. Générer les articles et services liés aux prestations
            $this->info("📦 Génération des articles et services...");
            $this->generateArticlesAndServices($prestations);

            // 5. Générer les tarifications si demandé
            if ($withTarifications) {
                $this->info("💰 Génération des tarifications...");
                $this->generateTarifications($prestations);
            }

            DB::commit();

            // Afficher les statistiques
            $this->displayStatistics();

            $this->info("\n✅ Génération terminée avec succès !");

        } catch (\Exception $e) {
            DB::rollBack();
            $this->error("❌ Erreur lors de la génération : " . $e->getMessage());
            return 1;
        }

        return 0;
    }

    protected function performPreChecks()
    {
        $this->info("🔍 Vérifications préalables...");

        // Vérifier les utilisateurs
        $usersCount = User::count();
        if ($usersCount === 0) {
            $this->error("❌ Aucun utilisateur trouvé. Veuillez d'abord créer des utilisateurs.");
            exit(1);
        }
        $this->info("   ✅ {$usersCount} utilisateurs trouvés");

        // Vérifier la connexion à la base de données
        try {
            DB::connection()->getPdo();
            $this->info("   ✅ Connexion à la base de données OK");
        } catch (\Exception $e) {
            $this->error("❌ Erreur de connexion à la base de données : " . $e->getMessage());
            exit(1);
        }

        $this->info("✅ Toutes les vérifications sont passées !");
    }

    protected function generateCategoriesPrestations(int $count): array
    {
        $progressBar = $this->output->createProgressBar($count);
        $categories = [];

        // Types de catégories prédéfinies
        $types = ['consultations', 'examens', 'soins', 'medicaments', 'chirurgie', 'hospitalisation', 'reeducation', 'prevention'];

        for ($i = 0; $i < $count; $i++) {
            if ($i < count($types)) {
                // Utiliser les types prédéfinis pour les premières catégories
                $factory = CategoriePrestation::factory()->{$types[$i]}();
            } else {
                // Utiliser le factory de base pour les autres
                $factory = CategoriePrestation::factory();
            }

            $categories[] = $factory->create();
            $progressBar->advance();
        }

        $progressBar->finish();
        $this->line("");

        return $categories;
    }

    protected function generateCategoriesBiensServices(int $count): array
    {
        $progressBar = $this->output->createProgressBar($count);
        $categoriesBiens = [];

        // Types de catégories biens/services
        $types = ['bien', 'service', 'medical', 'pharmacie', 'technique', 'administratif'];
        $parentCategories = [];

        for ($i = 0; $i < $count; $i++) {
            $factory = CategoryBienService::factory();

            // 70% de catégories principales, 30% de sous-catégories
            if ($i < $count * 0.7 || empty($parentCategories)) {
                // Catégorie principale
                if ($i < count($types)) {
                    $factory = $factory->{$types[$i]}();
                }

                $category = $factory->create();
                $parentCategories[] = $category;
            } else {
                // Sous-catégorie
                $parent = $this->faker->randomElement($parentCategories);
                $category = $factory->enfantDe($parent)->create();
            }

            $categoriesBiens[] = $category;
            $progressBar->advance();
        }

        $progressBar->finish();
        $this->line("");

        return $categoriesBiens;
    }

    protected function generatePrestations(int $count): array
    {
        $progressBar = $this->output->createProgressBar($count);
        $prestations = [];

        // Types de prestations
        $types = ['article', 'service'];

        for ($i = 0; $i < $count; $i++) {
            $factory = Prestation::factory();

            // 40% articles, 60% services
            if ($i < $count * 0.4) {
                $factory = $factory->article();
            } else {
                $factory = $factory->service();
            }

            // 80% actives, 20% inactives
            if ($i < $count * 0.8) {
                $factory = $factory->active();
            } else {
                $factory = $factory->inactive();
            }

            // 70% destinées à la vente
            if ($i < $count * 0.7) {
                $factory = $factory->destineVente();
            } else {
                $factory = $factory->nonDestineVente();
            }

            $prestations[] = $factory->create();
            $progressBar->advance();
        }

        $progressBar->finish();
        $this->line("");

        return $prestations;
    }

    protected function generateArticlesAndServices(array $prestations): void
    {
        $articles = [];
        $services = [];

        foreach ($prestations as $prestation) {
            if ($prestation->type === 'ARTICLE') {
                // Créer un article lié à cette prestation
                $article = Article::factory()->avecPrestation($prestation)->create();
                $articles[] = $article;
            } elseif ($prestation->type === 'SERVICE') {
                // Créer un service lié à cette prestation
                $service = Service::factory()->avecPrestation($prestation)->create();
                $services[] = $service;
            }
        }

        $this->line("");
        $this->info("   ✅ " . count($articles) . " articles créés");
        $this->info("   ✅ " . count($services) . " services créés");
    }

    protected function generateTarifications(array $prestations): void
    {
        // 1. Créer les 3 versions de tarification automatiques
        $this->line("   📋 Création des versions de tarification...");
        $versionStandard = VersionTarification::factory()->standard()->create();
        $versionVip = VersionTarification::factory()->vip()->create();
        $versionUrgence = VersionTarification::factory()->urgence()->create();

        $versions = [$versionStandard, $versionVip, $versionUrgence];
        $this->line("   ✅ 3 versions créées (STANDARD, VIP, URGENCE)");

        // 2. Créer les tarifications pour chaque version
        $this->line("   💰 Création des tarifications...");
        $tarifications = [];

        foreach ($versions as $version) {
            $count = count($prestations);

            if ($version->version === '2024.STANDARD') {
                for ($i = 0; $i < $count; $i++) {
                    $tarifications[] = Tarification::factory()->pourVersionStandard($version)->create();
                }
            } elseif ($version->version === '2024.VIP') {
                for ($i = 0; $i < $count; $i++) {
                    $tarifications[] = Tarification::factory()->pourVersionVip($version)->create();
                }
            } else { // URGENCE
                for ($i = 0; $i < $count; $i++) {
                    $tarifications[] = Tarification::factory()->pourVersionUrgence($version)->create();
                }
            }
        }

        $this->line("   ✅ " . count($tarifications) . " tarifications créées");

        // 3. Lier chaque prestation à chaque type de tarification
        $this->line("   🔗 Création des liaisons prestation-tarification...");
        $prestationTarifications = [];

        foreach ($prestations as $index => $prestation) {
            // Chaque prestation aura 3 tarifications (une pour chaque version)
            $tarifStandard = $tarifications[$index]; // Version STANDARD
            $tarifVip = $tarifications[count($prestations) + $index]; // Version VIP
            $tarifUrgence = $tarifications[2 * count($prestations) + $index]; // Version URGENCE

            // Liaison avec tarification standard (active)
            $prestationTarifications[] = self::PRESTATION_TARIFICATION_MODEL::factory()
                ->pourPrestation($prestation)
                ->avecTarification($tarifStandard)
                ->active()
                ->tarifStandard()
                ->create();

            // Liaison avec tarification VIP (active)
            $prestationTarifications[] = self::PRESTATION_TARIFICATION_MODEL::factory()
                ->pourPrestation($prestation)
                ->avecTarification($tarifVip)
                ->active()
                ->tarifVip()
                ->create();

            // Liaison avec tarification urgence (utilise VIP comme type)
            $prestationTarifications[] = self::PRESTATION_TARIFICATION_MODEL::factory()
                ->pourPrestation($prestation)
                ->avecTarification($tarifUrgence)
                ->active()
                ->tarifVip() // Utilise VIP pour représenter urgence
                ->create();
        }

        $this->line("   ✅ " . count($prestationTarifications) . " liaisons prestation-tarification créées");
        $this->line("");
    }

    protected function displayStatistics()
    {
        $this->info("\n📊 Statistiques de génération :");

        // Catégories prestations
        $totalCategories = CategoriePrestation::count();
        $this->line("   • Total catégories prestations : {$totalCategories}");

        // Catégories biens/services
        $totalCategoriesBiens = CategoryBienService::count();
        $categoriesParentales = CategoryBienService::whereNull('parent_id')->count();
        $sousCategories = CategoryBienService::whereNotNull('parent_id')->count();
        $categoriesActives = CategoryBienService::where('actif', true)->count();

        $this->line("   • Total catégories biens/services : {$totalCategoriesBiens}");
        $this->line("     - Catégories principales : {$categoriesParentales}");
        $this->line("     - Sous-catégories : {$sousCategories}");
        $this->line("     - Actives : {$categoriesActives} (" . round(($categoriesActives / $totalCategoriesBiens) * 100, 1) . "%)");

        // Répartition par type
        $biens = CategoryBienService::where('type', 'BIEN')->count();
        $services = CategoryBienService::where('type', 'SERVICE')->count();
        $this->line("   • Répartition par type :");
        $this->line("     - BIEN : {$biens} (" . round(($biens / $totalCategoriesBiens) * 100, 1) . "%)");
        $this->line("     - SERVICE : {$services} (" . round(($services / $totalCategoriesBiens) * 100, 1) . "%)");

        // Prestations
        $totalPrestations = Prestation::count();
        $prestationsActives = Prestation::where('is_active', true)->count();
        $articles = Prestation::where('type', 'ARTICLE')->count();
        $servicesPrestation = Prestation::where('type', 'SERVICE')->count();
        $destineesVente = Prestation::where('destine_vente', true)->count();

        $this->line("   • Total prestations : {$totalPrestations}");
        $this->line("     - Actives : {$prestationsActives} (" . round(($prestationsActives / $totalPrestations) * 100, 1) . "%)");
        $this->line("     - Articles : {$articles} (" . round(($articles / $totalPrestations) * 100, 1) . "%)");
        $this->line("     - Services : {$servicesPrestation} (" . round(($servicesPrestation / $totalPrestations) * 100, 1) . "%)");
        $this->line("     - Destinées vente : {$destineesVente} (" . round(($destineesVente / $totalPrestations) * 100, 1) . "%)");

        // Prix des prestations
        $prixMin = Prestation::min('prix');
        $prixMax = Prestation::max('prix');
        $prixMoyen = Prestation::avg('prix');

        $this->line("   • Prix des prestations :");
        $this->line("     - Min : {$prixMin} FCFA");
        $this->line("     - Max : {$prixMax} FCFA");
        $this->line("     - Moyen : " . round($prixMoyen) . " FCFA");

        // Articles
        $totalArticles = Article::count();
        if ($totalArticles > 0) {
            $articlesActifs = Article::where('is_active', true)->count();
            $articlesVente = Article::where('destine_vente', true)->count();
            $articlesPerissables = Article::where('perissable', true)->count();

            $this->line("   • Total articles : {$totalArticles}");
            $this->line("     - Actifs : {$articlesActifs} (" . round(($articlesActifs / $totalArticles) * 100, 1) . "%)");
            $this->line("     - Destinés vente : {$articlesVente} (" . round(($articlesVente / $totalArticles) * 100, 1) . "%)");
            $this->line("     - Périssables : {$articlesPerissables} (" . round(($articlesPerissables / $totalArticles) * 100, 1) . "%)");
        }

        // Services
        $totalServices = Service::count();
        if ($totalServices > 0) {
            $servicesActifs = Service::where('is_active', true)->count();
            $servicesVente = Service::where('destine_vente', true)->count();
            $servicesGratuits = Service::where('is_free', true)->count();

            $this->line("   • Total services : {$totalServices}");
            $this->line("     - Actifs : {$servicesActifs} (" . round(($servicesActifs / $totalServices) * 100, 1) . "%)");
            $this->line("     - Destinés vente : {$servicesVente} (" . round(($servicesVente / $totalServices) * 100, 1) . "%)");
            $this->line("     - Gratuits : {$servicesGratuits} (" . round(($servicesGratuits / $totalServices) * 100, 1) . "%)");
        }

        // Tarifications
        $totalVersions = VersionTarification::count();
        $totalTarifications = Tarification::count();
        $supportsPrestationTarifications = class_exists(self::PRESTATION_TARIFICATION_MODEL);
        $totalPrestationTarifications = $supportsPrestationTarifications
            ? self::PRESTATION_TARIFICATION_MODEL::count()
            : 0;

        if ($totalVersions > 0) {
            $this->line("   • Total versions tarifications : {$totalVersions}");
            $versionsActives = VersionTarification::whereNull('date_fin')->count();
            $this->line("     - Versions actives : {$versionsActives}");
        }

        if ($totalTarifications > 0) {
            $this->line("   • Total tarifications : {$totalTarifications}");
            $prixMinTarif = Tarification::min('price');
            $prixMaxTarif = Tarification::max('price');
            $prixMoyenTarif = Tarification::avg('price');

            $this->line("   • Prix des tarifications :");
            $this->line("     - Min : {$prixMinTarif} FCFA");
            $this->line("     - Max : {$prixMaxTarif} FCFA");
            $this->line("     - Moyen : " . round($prixMoyenTarif) . " FCFA");
        }

        if ($totalPrestationTarifications > 0) {
            $this->line("   • Total liaisons prestation-tarification : {$totalPrestationTarifications}");
            $liaisonsActives = self::PRESTATION_TARIFICATION_MODEL::where('status', 'active')->count();
            $tarifStandard = self::PRESTATION_TARIFICATION_MODEL::where('type_tarif', 'standard')->count();
            $tarifVip = self::PRESTATION_TARIFICATION_MODEL::where('type_tarif', 'vip')->count();

            $this->line("     - Liaisons actives : {$liaisonsActives} (" . round(($liaisonsActives / $totalPrestationTarifications) * 100, 1) . "%)");
            $this->line("     - Standard : {$tarifStandard} (" . round(($tarifStandard / $totalPrestationTarifications) * 100, 1) . "%)");
            $this->line("     - VIP : {$tarifVip} (" . round(($tarifVip / $totalPrestationTarifications) * 100, 1) . "%)");
        }
    }

    protected $faker;

    public function __construct()
    {
        parent::__construct();
        $this->faker = \Faker\Factory::create();
    }
}
