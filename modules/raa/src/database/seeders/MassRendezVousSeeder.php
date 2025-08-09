<?php

namespace Asnec\Raa\Database\Seeders;

use App\Models\Agent;
use Asnec\Raa\App\Models\Patient;
use Asnec\Raa\App\Models\RendezVous;
use Asnec\Consultations\App\Models\Consultation;
use Asnec\Referentiels\App\Models\Department;
use Asnec\Users\App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Faker\Factory as Faker;

class MassRendezVousSeeder extends Seeder
{
    protected $count = 5000;
    protected $batchSize = 100;
    protected $faker;
    
    public function setCount($count): void
    {
        $this->count = $count;
    }
    
    public function setBatchSize($batchSize): void
    {
        $this->batchSize = $batchSize;
    }
    
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Initialiser Faker
        $this->faker = Faker::create('fr_FR');
        
        // Vérifier qu'il y a des patients et des agents
        if (Patient::count() === 0) {
            $this->command->error('Aucun patient trouvé. Veuillez d\'abord créer des patients.');
            return;
        }

        if (Agent::count() === 0) {
            $this->command->error('Aucun agent trouvé. Veuillez d\'abord créer des agents.');
            return;
        }

        if (Department::count() === 0) {
            $this->command->error('Aucun département trouvé. Veuillez d\'abord créer des départements.');
            return;
        }

        $this->command->info("Début de la génération de {$this->count} rendez-vous...");
        
        $batchSize = $this->batchSize;
        $totalRendezVous = $this->count;
        $progressBar = $this->command->getOutput()->createProgressBar($totalRendezVous);
        
        try {
            DB::beginTransaction();
            
            for ($i = 0; $i < $totalRendezVous; $i += $batchSize) {
                $currentBatchSize = min($batchSize, $totalRendezVous - $i);
                
                // Générer les rendez-vous par lot avec distribution réaliste
                $this->generateRendezVousBatch($currentBatchSize);
                
                $progressBar->advance($currentBatchSize);
                
                // Log de progression
                if (($i + $batchSize) % 1000 === 0) {
                    Log::channel('asnec-health')->info("Progression génération rendez-vous: " . ($i + $batchSize) . "/" . $totalRendezVous);
                }
            }
            
            DB::commit();
            $progressBar->finish();
            
            $this->command->newLine();
            $this->command->info("✅ Génération de {$totalRendezVous} rendez-vous terminée avec succès !");
            
            // Statistiques finales
            $this->displayStatistics();
            
        } catch (\Exception $e) {
            DB::rollBack();
            $progressBar->finish();
            
            $this->command->newLine();
            $this->command->error('❌ Erreur lors de la génération des rendez-vous: ' . $e->getMessage());
            
            Log::channel('asnec-health')->error('Erreur lors de la génération massive de rendez-vous', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
        }
    }
    
    /**
     * Générer un lot de rendez-vous avec distribution réaliste
     */
    private function generateRendezVousBatch(int $batchSize): void
    {
        // Distribution des types de rendez-vous
        $distributions = [
            'prevu' => 40,      // 40% de rendez-vous prévus
            'effectue' => 35,   // 35% de rendez-vous effectués  
            'annule' => 15,     // 15% de rendez-vous annulés
            'reporte' => 10,    // 10% de rendez-vous reportés
        ];
        
        // Distribution des motifs
        $motifsDistribution = [
            'Consultation' => 50,   // 50% consultations
            'Suivi' => 25,         // 25% suivis
            'Examen' => 15,        // 15% examens
            'Contrôle' => 8,       // 8% contrôles
            'Autre' => 2,          // 2% autres
        ];
        
        // Distribution urgence/normal
        $urgenceDistribution = [
            'normal' => 85,    // 85% normal
            'urgent' => 15,    // 15% urgent
        ];
        
        for ($i = 0; $i < $batchSize; $i++) {
            $statut = $this->getRandomFromDistribution($distributions);
            $motif = $this->getRandomFromDistribution($motifsDistribution);
            $etat = $this->getRandomFromDistribution($urgenceDistribution);
            
            $this->createRendezVous($statut, $motif, $etat);
        }
    }
    
    /**
     * Créer un rendez-vous selon les paramètres
     */
    private function createRendezVous(string $statut, string $motif, string $etat): void
    {
        $factory = RendezVous::factory();
        
        // Appliquer les états selon le statut
        switch ($statut) {
            case 'prevu':
                $factory = $factory->prevu();
                break;
            case 'effectue':
                $factory = $factory->effectue();
                break;
            case 'annule':
                $factory = $factory->annule();
                break;
            case 'reporte':
                $factory = $factory->reporte();
                break;
        }
        
        // Appliquer le motif
        switch ($motif) {
            case 'Consultation':
                $factory = $factory->consultation();
                break;
            case 'Suivi':
                $factory = $factory->suivi();
                break;
            case 'Examen':
                $factory = $factory->examen();
                break;
            case 'Contrôle':
                $factory = $factory->controle();
                break;
            case 'Autre':
                $factory = $factory->motifAutre();
                break;
        }
        
        // Appliquer l'état d'urgence
        if ($etat === 'urgent') {
            $factory = $factory->urgent();
        } else {
            $factory = $factory->normal();
        }
        
        // Ajouter des variations aléatoires
        if ($this->faker->boolean(30)) { // 30% chance d'avoir un rappel
            $factory = $factory->avecRappel();
        }
        
        if ($this->faker->boolean(20)) { // 20% chance d'être lié à une consultation
            $factory = $factory->avecConsultation();
        }
        
        // Appliquer les horaires d'ouverture pour 80% des rendez-vous
        if ($this->faker->boolean(80)) {
            $factory = $factory->heuresOuverture();
        }
        
        // Créer le rendez-vous
        $rendezVous = $factory->create();
        
        // Créer quelques sous-rendez-vous (5% de chance)
        if ($this->faker->boolean(5)) {
            $nbSousRendezVous = $this->faker->numberBetween(1, 2);
            for ($j = 0; $j < $nbSousRendezVous; $j++) {
                RendezVous::factory()
                    ->enfantDe($rendezVous)
                    ->create();
            }
        }
    }
    
    /**
     * Obtenir un élément aléatoire selon une distribution
     */
    private function getRandomFromDistribution(array $distribution): string
    {
        $random = rand(1, 100);
        $cumulative = 0;
        
        foreach ($distribution as $key => $percentage) {
            $cumulative += $percentage;
            if ($random <= $cumulative) {
                return $key;
            }
        }
        
        return array_key_first($distribution);
    }
    
    /**
     * Afficher les statistiques de génération
     */
    private function displayStatistics(): void
    {
        $this->command->newLine();
        $this->command->info('📊 Statistiques de génération:');
        
        $totalRendezVous = RendezVous::count();
        $rendezVousUrgents = RendezVous::where('etat', 'urgent')->count();
        $rendezVousAvecRappel = RendezVous::whereNotNull('date_rappel')->count();
        $rendezVousAvecConsultation = RendezVous::whereNotNull('consultation_id')->count();
        $sousRendezVous = RendezVous::whereNotNull('parent_id')->count();
        
        $this->command->line("   • Total rendez-vous: {$totalRendezVous}");
        $this->command->line("   • Rendez-vous urgents: {$rendezVousUrgents}");
        $this->command->line("   • Rendez-vous avec rappel: {$rendezVousAvecRappel}");
        $this->command->line("   • Rendez-vous liés à consultation: {$rendezVousAvecConsultation}");
        $this->command->line("   • Sous-rendez-vous: {$sousRendezVous}");
        
        // Statistiques des statuts
        $statuts = RendezVous::selectRaw('statut, COUNT(*) as count')
            ->groupBy('statut')
            ->orderBy('count', 'desc')
            ->get();
            
        $this->command->line("   • Répartition par statut:");
        foreach ($statuts as $statut) {
            $percentage = round(($statut->count / $totalRendezVous) * 100, 1);
            $this->command->line("     - {$statut->statut}: {$statut->count} ({$percentage}%)");
        }
        
        // Statistiques des motifs
        $motifs = RendezVous::selectRaw('motif, COUNT(*) as count')
            ->groupBy('motif')
            ->orderBy('count', 'desc')
            ->get();
            
        $this->command->line("   • Répartition par motif:");
        foreach ($motifs as $motif) {
            $percentage = round(($motif->count / $totalRendezVous) * 100, 1);
            $this->command->line("     - {$motif->motif}: {$motif->count} ({$percentage}%)");
        }
        
        // Statistiques des états
        $etats = RendezVous::selectRaw('etat, COUNT(*) as count')
            ->groupBy('etat')
            ->orderBy('count', 'desc')
            ->get();
            
        $this->command->line("   • Répartition par état:");
        foreach ($etats as $etat) {
            $percentage = round(($etat->count / $totalRendezVous) * 100, 1);
            $this->command->line("     - {$etat->etat}: {$etat->count} ({$percentage}%)");
        }
        
        // Statistiques temporelles
        $aujourdhui = RendezVous::whereDate('date_programme', now())->count();
        $cetteSemaine = RendezVous::whereBetween('date_programme', [
            now()->startOfWeek()->format('Y-m-d'),
            now()->endOfWeek()->format('Y-m-d')
        ])->count();
        $ceMois = RendezVous::whereBetween('date_programme', [
            now()->startOfMonth()->format('Y-m-d'),
            now()->endOfMonth()->format('Y-m-d')
        ])->count();
        
        $this->command->line("   • Répartition temporelle:");
        $this->command->line("     - Aujourd'hui: {$aujourdhui}");
        $this->command->line("     - Cette semaine: {$cetteSemaine}");
        $this->command->line("     - Ce mois: {$ceMois}");
    }
}