<?php

namespace App\Console\Commands;

use Asnec\Raa\Database\Seeders\MassReceptionSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class GenerateReceptionsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'receptions:generate 
                            {--count=5000 : Nombre de réceptions à générer}
                            {--batch=100 : Taille des lots pour l\'optimisation}
                            {--force : Forcer la génération même si des réceptions existent déjà}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Générer un grand nombre de réceptions avec des données réalistes';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $count = (int) $this->option('count');
        $batch = (int) $this->option('batch');
        $force = $this->option('force');

        // Vérifier si des réceptions existent déjà
        $existingReceptions = \Asnec\Raa\App\Models\Reception::count();
        if ($existingReceptions > 0 && !$force) {
            if (!$this->confirm("Il y a déjà {$existingReceptions} réceptions dans la base de données. Voulez-vous continuer ?")) {
                $this->info('Génération annulée.');
                return 0;
            }
        }

        $this->info("🚀 Début de la génération de {$count} réceptions...");
        $this->info("📦 Taille des lots: {$batch}");
        
        // Vérifications préalables
        $this->performPreChecks();
        
        // Créer une instance du seeder et l'exécuter
        $seeder = new MassReceptionSeeder();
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
            $this->error('❌ Aucun patient trouvé. Veuillez d\'abord générer des patients.');
            exit(1);
        }
        $this->info("   ✅ {$patientsCount} patients trouvés");
        
        // Vérifier les utilisateurs
        $usersCount = \Asnec\Users\App\Models\User::count();
        if ($usersCount === 0) {
            $this->error('❌ Aucun utilisateur trouvé. Veuillez d\'abord créer des utilisateurs.');
            exit(1);
        }
        $this->info("   ✅ {$usersCount} utilisateurs trouvés");
        
        // Vérifier les départements
        $departmentsCount = \Asnec\Referentiels\App\Models\Department::count();
        if ($departmentsCount === 0) {
            $this->error('❌ Aucun département trouvé. Veuillez d\'abord exécuter DepartmentSeeder.');
            exit(1);
        }
        $this->info("   ✅ {$departmentsCount} départements trouvés");
        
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