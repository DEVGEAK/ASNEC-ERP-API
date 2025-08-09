<?php

namespace App\Console\Commands;

use Asnec\Raa\Database\Seeders\MassRendezVousSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class GenerateRendezVousCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'rendezvous:generate 
                            {--count=5000 : Nombre de rendez-vous à générer}
                            {--batch=100 : Taille des lots pour l\'optimisation}
                            {--force : Forcer la génération même si des rendez-vous existent déjà}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Générer un grand nombre de rendez-vous avec des données réalistes';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $count = (int) $this->option('count');
        $batch = (int) $this->option('batch');
        $force = $this->option('force');

        // Vérifier si des rendez-vous existent déjà
        $existingRendezVous = \Asnec\Raa\App\Models\RendezVous::count();
        if ($existingRendezVous > 0 && !$force) {
            if (!$this->confirm("Il y a déjà {$existingRendezVous} rendez-vous dans la base de données. Voulez-vous continuer ?")) {
                $this->info('Génération annulée.');
                return 0;
            }
        }

        $this->info("🚀 Début de la génération de {$count} rendez-vous...");
        $this->info("📦 Taille des lots: {$batch}");
        
        // Vérifications préalables
        $this->performPreChecks();
        
        // Créer une instance du seeder et l'exécuter
        $seeder = new MassRendezVousSeeder();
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
        
        // Vérifier les patients
        $patientsCount = \Asnec\Raa\App\Models\Patient::count();
        if ($patientsCount === 0) {
            $this->error('❌ Aucun patient trouvé. Veuillez d\'abord créer des patients.');
            exit(1);
        }
        $this->info("   ✅ {$patientsCount} patients trouvés");
        
        // Vérifier les agents
        $agentsCount = \App\Models\Agent::count();
        if ($agentsCount === 0) {
            $this->error('❌ Aucun agent trouvé. Veuillez d\'abord créer des agents.');
            exit(1);
        }
        $this->info("   ✅ {$agentsCount} agents trouvés");
        
        // Vérifier les départements
        $departmentsCount = \Asnec\Referentiels\App\Models\Department::count();
        if ($departmentsCount === 0) {
            $this->error('❌ Aucun département trouvé. Veuillez d\'abord créer des départements.');
            exit(1);
        }
        $this->info("   ✅ {$departmentsCount} départements trouvés");
        
        // Vérifier les utilisateurs
        $usersCount = \Asnec\Users\App\Models\User::count();
        if ($usersCount === 0) {
            $this->error('❌ Aucun utilisateur trouvé. Veuillez d\'abord créer des utilisateurs.');
            exit(1);
        }
        $this->info("   ✅ {$usersCount} utilisateurs trouvés");
        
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