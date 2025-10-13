<?php

namespace App\Console\Commands;

use Asnec\Referentiels\Database\Seeders\MassAssistantConsultationSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class GenerateAssistantConsultationCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'assistant-consultations:generate 
                            {--count=50 : Nombre d\'assistant consultations à générer}
                            {--batch=10 : Taille des lots pour l\'optimisation}
                            {--force : Forcer la génération même si des données existent déjà}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Générer un grand nombre d\'assistant consultations avec toutes les données associées';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $count = (int) $this->option('count');
        $batch = (int) $this->option('batch');
        $force = $this->option('force');

        // Vérifier si des assistant consultations existent déjà
        $existingAssistants = \Asnec\Referentiels\App\Models\AssistantConsultation::count();
        if ($existingAssistants > 0 && !$force) {
            if (!$this->confirm("Il y a déjà {$existingAssistants} assistant consultations dans la base de données. Voulez-vous continuer ?")) {
                $this->info('Génération annulée.');
                return 0;
            }
        }

        $this->info("🚀 Début de la génération de {$count} assistant consultations...");
        $this->info("📦 Taille des lots: {$batch}");
        
        // Vérifications préalables
        $this->performPreChecks();
        
        // Créer une instance du seeder et l'exécuter
        $seeder = new MassAssistantConsultationSeeder();
        $seeder->setCommand($this);
        $seeder->setCount($count);
        $seeder->setBatchSize($batch);
        
        try {
            $seeder->run();
            $this->info('✅ Génération terminée avec succès !');
            return 0;
        } catch (\Exception $e) {
            $this->error('❌ Erreur lors de la génération: ' . $e->getMessage());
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
        
        // Vérifier les pathologies
        $pathologiesCount = \Asnec\Referentiels\App\Models\Pathologie::count();
        if ($pathologiesCount === 0) {
            $this->error('❌ Aucune pathologie trouvée. Veuillez d\'abord exécuter MedicalDataSeeder.');
            exit(1);
        }
        $this->info("   ✅ {$pathologiesCount} pathologies trouvées");
        
        // Vérifier les symptômes
        $symptomesCount = \Asnec\Referentiels\App\Models\Symptome::count();
        if ($symptomesCount === 0) {
            $this->error('❌ Aucun symptôme trouvé. Veuillez d\'abord exécuter MedicalDataSeeder.');
            exit(1);
        }
        $this->info("   ✅ {$symptomesCount} symptômes trouvés");
        
        // Vérifier les prestations
        $prestationsCount = \Asnec\Referentiels\App\Models\Prestation::count();
        if ($prestationsCount === 0) {
            $this->warn('⚠️  Aucune prestation trouvée. Les protocoles ne pourront pas être générés.');
            $this->info('   💡 Pour générer des prestations : php artisan categories-prestations:generate --prestations=100');
        } else {
            $this->info("   ✅ {$prestationsCount} prestations trouvées");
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
