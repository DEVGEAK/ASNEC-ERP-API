<?php

namespace App\Console\Commands;

use Asnec\Referentiels\Database\Seeders\MassPropositionHypotheseSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class GeneratePropositionHypotheseCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'hypotheses:generate
                            {--propositions-per-pathology=1 : Nombre de propositions par pathologie}
                            {--symptomes-min=3 : Nombre minimum de symptômes par proposition}
                            {--symptomes-max=8 : Nombre maximum de symptômes par proposition}
                            {--batch=50 : Taille des lots pour l\'optimisation}
                            {--force : Forcer la génération même si des données existent déjà}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Générer les propositions d\'hypothèses avec leurs symptômes associés';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $propositionsPerPathology = (int) $this->option('propositions-per-pathology');
        $symptomesMin = (int) $this->option('symptomes-min');
        $symptomesMax = (int) $this->option('symptomes-max');
        $batch = (int) $this->option('batch');
        $force = $this->option('force');

        // Validation des paramètres
        if ($symptomesMin > $symptomesMax) {
            $this->error('❌ Le nombre minimum de symptômes ne peut pas être supérieur au maximum.');
            return 1;
        }

        if ($propositionsPerPathology < 1) {
            $this->error('❌ Le nombre de propositions par pathologie doit être au moins 1.');
            return 1;
        }

        // Vérifier si des données existent déjà
        $existingPropositions = \Asnec\Referentiels\App\Models\PropositionHypothese::count();

        if ($existingPropositions > 0 && !$force) {
            $this->warn("⚠️  {$existingPropositions} propositions d'hypothèses existent déjà.");
            $this->newLine();

            if (!$this->confirm("Voulez-vous continuer et ajouter de nouvelles propositions ?")) {
                $this->info('Génération annulée.');
                return 0;
            }
        }

        $this->info("🚀 Début de la génération des propositions d'hypothèses...");
        $this->info("📦 Paramètres:");
        $this->line("   • Propositions par pathologie: {$propositionsPerPathology}");
        $this->line("   • Symptômes par proposition: {$symptomesMin} à {$symptomesMax}");
        $this->line("   • Taille des lots: {$batch}");
        $this->newLine();

        // Vérifications préalables
        $this->performPreChecks();

        // Créer une instance du seeder et l'exécuter
        $seeder = new MassPropositionHypotheseSeeder();
        $seeder->setCommand($this);
        $seeder->setPropositionsPerPathology($propositionsPerPathology);
        $seeder->setSymptomesRange($symptomesMin, $symptomesMax);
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

        // Vérifier les pathologies
        $pathologiesCount = \Asnec\Referentiels\App\Models\Pathologie::count();
        if ($pathologiesCount === 0) {
            $this->error('❌ Aucune pathologie trouvée. Veuillez d\'abord exécuter medical:generate.');
            exit(1);
        }
        $this->info("   ✅ {$pathologiesCount} pathologies trouvées");

        // Vérifier les symptômes
        $symptomesCount = \Asnec\Referentiels\App\Models\Symptome::count();
        if ($symptomesCount === 0) {
            $this->error('❌ Aucun symptôme trouvé. Veuillez d\'abord exécuter medical:generate.');
            exit(1);
        }
        $this->info("   ✅ {$symptomesCount} symptômes trouvés");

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
