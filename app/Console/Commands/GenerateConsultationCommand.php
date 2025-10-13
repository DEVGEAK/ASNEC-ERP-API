<?php

namespace App\Console\Commands;

use Asnec\Consultations\Database\Seeders\MassConsultationSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class GenerateConsultationCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'consultations:generate 
                            {--count=100 : Nombre de consultations à générer}
                            {--batch=20 : Taille des lots pour l\'optimisation}
                            {--force : Forcer la génération même si des données existent déjà}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Générer un grand nombre de consultations avec toutes les données associées';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $count = (int) $this->option('count');
        $batch = (int) $this->option('batch');
        $force = $this->option('force');

        // Vérifier si des consultations existent déjà
        $existingConsultations = \Asnec\Consultations\App\Models\Consultation::count();
        if ($existingConsultations > 0 && !$force) {
            if (!$this->confirm("Il y a déjà {$existingConsultations} consultations dans la base de données. Voulez-vous continuer ?")) {
                $this->info('Génération annulée.');
                return 0;
            }
        }

        $this->info("🚀 Début de la génération de {$count} consultations...");
        $this->info("📦 Taille des lots: {$batch}");
        
        // Vérifications préalables
        $this->performPreChecks();
        
        // Créer une instance du seeder et l'exécuter
        $seeder = new MassConsultationSeeder();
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
        
        // Vérifier les agents
        $agentsCount = \App\Models\Agent::count();
        if ($agentsCount === 0) {
            $this->error('❌ Aucun agent trouvé. Veuillez d\'abord créer des agents.');
            exit(1);
        }
        $this->info("   ✅ {$agentsCount} agents trouvés");
        
        // Vérifier les patients
        $patientsCount = \Asnec\Raa\App\Models\Patient::count();
        if ($patientsCount === 0) {
            $this->error('❌ Aucun patient trouvé. Veuillez d\'abord générer des patients.');
            exit(1);
        }
        $this->info("   ✅ {$patientsCount} patients trouvés");
        
        // Vérifier les réceptions
        $receptionsCount = \Asnec\Raa\App\Models\Reception::count();
        if ($receptionsCount === 0) {
            $this->error('❌ Aucune réception trouvée. Veuillez d\'abord générer des réceptions.');
            exit(1);
        }
        $this->info("   ✅ {$receptionsCount} réceptions trouvées");
        
        // Vérifier les départements
        $departmentsCount = \Asnec\Referentiels\App\Models\Department::count();
        if ($departmentsCount === 0) {
            $this->error('❌ Aucun département trouvé. Veuillez d\'abord créer des départements.');
            exit(1);
        }
        $this->info("   ✅ {$departmentsCount} départements trouvés");
        
        // Vérifier les pathologies
        $pathologiesCount = \Asnec\Referentiels\App\Models\Pathologie::count();
        if ($pathologiesCount === 0) {
            $this->warn('⚠️  Aucune pathologie trouvée. Les diagnostiques et hypothèses ne seront pas générés.');
            $this->info('   💡 Pour générer des pathologies : php artisan medical:generate --categories-pathologies=50');
        } else {
            $this->info("   ✅ {$pathologiesCount} pathologies trouvées");
        }
        
        // Vérifier les symptômes
        $symptomesCount = \Asnec\Referentiels\App\Models\Symptome::count();
        if ($symptomesCount === 0) {
            $this->warn('⚠️  Aucun symptôme trouvé. Les symptômes ne seront pas générés.');
            $this->info('   💡 Pour générer des symptômes : php artisan medical:generate --categories-symptomes=50');
        } else {
            $this->info("   ✅ {$symptomesCount} symptômes trouvés");
        }
        
        // Vérifier les plaintes
        $plaintesCount = \Asnec\Referentiels\App\Models\Plainte::count();
        if ($plaintesCount === 0) {
            $this->warn('⚠️  Aucune plainte trouvée. Les plaintes ne seront pas générées.');
            $this->info('   💡 Pour générer des plaintes : php artisan medical:generate --categories-plaintes=50');
        } else {
            $this->info("   ✅ {$plaintesCount} plaintes trouvées");
        }
        
        // Vérifier les prestations
        $prestationsCount = \Asnec\Referentiels\App\Models\Prestation::count();
        if ($prestationsCount === 0) {
            $this->warn('⚠️  Aucune prestation trouvée. Les prescriptions ne seront pas générées.');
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
