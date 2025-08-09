<?php

namespace App\Console\Commands;

use Asnec\Raa\Database\Seeders\MassPatientSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class GeneratePatientsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'patients:generate 
                            {--count=10000 : Nombre de patients à générer}
                            {--batch=100 : Taille des lots pour l\'optimisation}
                            {--force : Forcer la génération même si des patients existent déjà}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Générer un grand nombre de patients avec des données réalistes';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $count = (int) $this->option('count');
        $batch = (int) $this->option('batch');
        $force = $this->option('force');

        // Vérifier si des patients existent déjà
        $existingPatients = \Asnec\Raa\App\Models\Patient::count();
        if ($existingPatients > 0 && !$force) {
            if (!$this->confirm("Il y a déjà {$existingPatients} patients dans la base de données. Voulez-vous continuer ?")) {
                $this->info('Génération annulée.');
                return 0;
            }
        }

        $this->info("🚀 Début de la génération de {$count} patients...");
        $this->info("📦 Taille des lots: {$batch}");
        
        // Vérifications préalables
        $this->performPreChecks();
        
        // Créer une instance du seeder et l'exécuter
        $seeder = new MassPatientSeeder();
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
        
        // Vérifier les professions
        $professionsCount = \Asnec\Referentiels\App\Models\Profession::count();
        if ($professionsCount === 0) {
            $this->error('❌ Aucune profession trouvée. Veuillez d\'abord exécuter ProfessionSeeder.');
            exit(1);
        }
        $this->info("   ✅ {$professionsCount} professions trouvées");
        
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