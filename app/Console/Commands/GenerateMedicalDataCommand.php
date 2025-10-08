<?php

namespace App\Console\Commands;

use Asnec\Referentiels\Database\Seeders\MassMedicalDataSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class GenerateMedicalDataCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'medical:generate
                            {--categories-symptomes=10 : Nombre de catégories de symptômes à générer}
                            {--categories-plaintes=10 : Nombre de catégories de plaintes à générer}
                            {--categories-pathologies=15 : Nombre de catégories de pathologies à générer}
                            {--batch=50 : Taille des lots pour l\'optimisation}
                            {--force : Forcer la génération même si des données existent déjà}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Générer les catégories et données médicales (symptômes, plaintes, pathologies)';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $categoriesSymptomes = (int) $this->option('categories-symptomes');
        $categoriesPlaintes = (int) $this->option('categories-plaintes');
        $categoriesPathologies = (int) $this->option('categories-pathologies');
        $batch = (int) $this->option('batch');
        $force = $this->option('force');

        // Vérifier si des données existent déjà
        $existingSymptomes = \Asnec\Referentiels\App\Models\Symptome::count();
        $existingPlaintes = \Asnec\Referentiels\App\Models\Plainte::count();
        $existingPathologies = \Asnec\Referentiels\App\Models\Pathologie::count();

        $totalExisting = $existingSymptomes + $existingPlaintes + $existingPathologies;

        if ($totalExisting > 0 && !$force) {
            $this->warn("⚠️  Données existantes détectées:");
            $this->line("   • Symptômes: {$existingSymptomes}");
            $this->line("   • Plaintes: {$existingPlaintes}");
            $this->line("   • Pathologies: {$existingPathologies}");
            $this->newLine();

            if (!$this->confirm("Voulez-vous continuer et ajouter de nouvelles données ?")) {
                $this->info('Génération annulée.');
                return 0;
            }
        }

        $this->info("🚀 Début de la génération des données médicales...");
        $this->info("📦 Paramètres:");
        $this->line("   • Catégories de symptômes: {$categoriesSymptomes}");
        $this->line("   • Catégories de plaintes: {$categoriesPlaintes}");
        $this->line("   • Catégories de pathologies: {$categoriesPathologies}");
        $this->line("   • Taille des lots: {$batch}");
        $this->newLine();

        // Vérifications préalables
        $this->performPreChecks();

        // Créer une instance du seeder et l'exécuter
        $seeder = new MassMedicalDataSeeder();
        $seeder->setCommand($this);
        $seeder->setCounts($categoriesSymptomes, $categoriesPlaintes, $categoriesPathologies);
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

        // Vérifier les départements (optionnel)
        $departmentsCount = \Asnec\Referentiels\App\Models\Department::count();
        if ($departmentsCount === 0) {
            $this->warn('   ⚠️  Aucun département trouvé. Les associations avec les départements seront ignorées.');
        } else {
            $this->info("   ✅ {$departmentsCount} départements trouvés");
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
