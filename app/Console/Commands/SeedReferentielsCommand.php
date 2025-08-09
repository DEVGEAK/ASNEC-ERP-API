<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;

class SeedReferentielsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'referentiels:seed 
                            {--plaintes : Seeder uniquement les plaintes}
                            {--symptomes : Seeder uniquement les symptômes}
                            {--pathologies : Seeder uniquement les pathologies}
                            {--all : Seeder tous les référentiels (par défaut)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Seeder les données de référentiels médicaux (plaintes, symptômes, pathologies)';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('🚀 Début du seeding des référentiels médicaux...');

        $plaintes = $this->option('plaintes');
        $symptomes = $this->option('symptomes');
        $pathologies = $this->option('pathologies');
        $all = $this->option('all') || (!$plaintes && !$symptomes && !$pathologies);

        try {
            if ($all || $plaintes) {
                $this->info('📋 Seeding des plaintes...');
                $this->seedPlaintes();
            }

            if ($all || $symptomes) {
                $this->info('🔍 Seeding des symptômes...');
                $this->seedSymptomes();
            }

            if ($all || $pathologies) {
                $this->info('🏥 Seeding des pathologies...');
                $this->seedPathologies();
            }

            $this->newLine();
            $this->info('✅ Seeding des référentiels terminé avec succès !');
            $this->displayStatistics();

        } catch (\Exception $e) {
            $this->error('❌ Erreur lors du seeding: ' . $e->getMessage());
            return 1;
        }

        return 0;
    }

    /**
     * Seed les plaintes
     */
    private function seedPlaintes(): void
    {
        $seeder = new \Asnec\Referentiels\Database\Seeders\PlainteSeeder();
        $seeder->setCommand($this);
        $seeder->run();
    }

    /**
     * Seed les symptômes
     */
    private function seedSymptomes(): void
    {
        $seeder = new \Asnec\Referentiels\Database\Seeders\SymptomeSeeder();
        $seeder->setCommand($this);
        $seeder->run();
    }

    /**
     * Seed les pathologies
     */
    private function seedPathologies(): void
    {
        $seeder = new \Asnec\Referentiels\Database\Seeders\PathologieSeeder();
        $seeder->setCommand($this);
        $seeder->run();
    }

    /**
     * Afficher les statistiques
     */
    private function displayStatistics(): void
    {
        $this->newLine();
        $this->info('📊 Statistiques des référentiels:');

        $plaintesCount = \Asnec\Referentiels\App\Models\Plainte::count();
        $symptomesCount = \Asnec\Referentiels\App\Models\Symptome::count();
        $pathologiesCount = \Asnec\Referentiels\App\Models\Pathologie::count();

        $this->line("   • Plaintes: {$plaintesCount}");
        $this->line("   • Symptômes: {$symptomesCount}");
        $this->line("   • Pathologies: {$pathologiesCount}");
        $this->line("   • Total: " . ($plaintesCount + $symptomesCount + $pathologiesCount));
    }
}