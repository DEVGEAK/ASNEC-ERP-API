<?php

namespace App\Console\Commands;

use Asnec\Referentiels\Database\Seeders\MassArticleServiceSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class GenerateArticleServiceCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'articles-services:generate
                            {--articles=50 : Nombre d\'articles à générer}
                            {--services=30 : Nombre de services à générer}
                            {--no-tarifications : Ne pas créer les tarifications}
                            {--batch=50 : Taille des lots pour l\'optimisation}
                            {--force : Forcer la génération même si des données existent déjà}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Générer des articles, services et leurs tarifications';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $articlesCount = (int) $this->option('articles');
        $servicesCount = (int) $this->option('services');
        $noTarifications = $this->option('no-tarifications');
        $batch = (int) $this->option('batch');
        $force = $this->option('force');

        // Validation des paramètres
        if ($articlesCount < 0 || $servicesCount < 0) {
            $this->error('❌ Le nombre d\'articles et de services ne peut pas être négatif.');
            return 1;
        }

        if ($articlesCount === 0 && $servicesCount === 0) {
            $this->error('❌ Vous devez générer au moins des articles ou des services.');
            return 1;
        }

        // Vérifier si des données existent déjà
        $existingArticles = \Asnec\Comptabilite\App\Models\Article::count();
        $existingServices = \Asnec\Referentiels\App\Models\Service::count();
        $totalExisting = $existingArticles + $existingServices;

        if ($totalExisting > 0 && !$force) {
            $this->warn("⚠️  Données existantes détectées:");
            $this->line("   • Articles: {$existingArticles}");
            $this->line("   • Services: {$existingServices}");
            $this->newLine();

            if (!$this->confirm("Voulez-vous continuer et ajouter de nouvelles données ?")) {
                $this->info('Génération annulée.');
                return 0;
            }
        }

        $this->info("🚀 Début de la génération des articles et services...");
        $this->info("📦 Paramètres:");
        $this->line("   • Articles à générer: {$articlesCount}");
        $this->line("   • Services à générer: {$servicesCount}");
        $this->line("   • Créer les tarifications: " . ($noTarifications ? 'Non' : 'Oui'));
        $this->line("   • Taille des lots: {$batch}");
        $this->newLine();

        // Vérifications préalables
        $this->performPreChecks();

        // Créer une instance du seeder et l'exécuter
        $seeder = new MassArticleServiceSeeder();
        $seeder->setCommand($this);
        $seeder->setCounts($articlesCount, $servicesCount);
        $seeder->setCreateTarifications(!$noTarifications);
        $seeder->setBatchSize($batch);

        try {
            $seeder->run();
            $this->newLine();
            $this->info('✅ Génération terminée avec succès !');
            return 0;
        } catch (\Exception $e) {
            $this->newLine();
            $this->error('❌ Erreur lors de la génération: ' . $e->getMessage());
            $this->error('   Trace: ' . $e->getTraceAsString());
            return 1;
        }
    }

    /**
     * Effectuer les vérifications préalables
     */
    private function performPreChecks(): void
    {
        $this->info('🔍 Vérifications préalables...');

        // Vérifier les utilisateurs
        $usersCount = \Asnec\Users\App\Models\User::count();
        if ($usersCount === 0) {
            $this->error('❌ Aucun utilisateur trouvé. Veuillez d\'abord créer des utilisateurs.');
            exit(1);
        }
        $this->info("   ✅ {$usersCount} utilisateurs trouvés");

        // Vérifier les catégories de biens/services (sera créé automatiquement par le seeder si nécessaire)
        $categoriesCount = \Asnec\Referentiels\App\Models\CategoryBienService::count();
        if ($categoriesCount === 0) {
            $this->warn('   ⚠️  Aucune catégorie de biens/services trouvée. Elles seront créées automatiquement.');
        } else {
            $this->info("   ✅ {$categoriesCount} catégories de biens/services trouvées");
        }

        // Vérifier la connexion à la base de données
        try {
            DB::connection()->getPdo();
            $this->info('   ✅ Connexion à la base de données OK');
        } catch (\Exception $e) {
            $this->error('❌ Erreur de connexion à la base de données: ' . $e->getMessage());
            exit(1);
        }

        $this->info('✅ Toutes les vérifications sont passées !');
        $this->newLine();
    }
}
