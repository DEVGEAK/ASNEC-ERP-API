<?php

namespace Asnec\Raa\Database\Seeders;

use Asnec\Raa\App\Models\Reception;
use Asnec\Raa\App\Models\Patient;
use Asnec\Raa\App\Models\Admission;
use Asnec\Raa\App\Models\Facture;
use Asnec\Referentiels\App\Models\Department;
use Asnec\Users\App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class MassReceptionSeeder extends Seeder
{
    protected $count = 5000;
    protected $batchSize = 100;
    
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
        // Vérifier qu'il y a des patients, utilisateurs et départements
        if (Patient::count() === 0) {
            $this->command->error('Aucun patient trouvé. Veuillez d\'abord générer des patients.');
            return;
        }

        if (User::count() === 0) {
            $this->command->error('Aucun utilisateur trouvé. Veuillez d\'abord exécuter UserSeeder.');
            return;
        }

        if (Department::count() === 0) {
            $this->command->error('Aucun département trouvé. Veuillez d\'abord exécuter DepartmentSeeder.');
            return;
        }

        $this->command->info("Début de la génération de {$this->count} réceptions...");
        
        $batchSize = $this->batchSize;
        $totalReceptions = $this->count;
        $progressBar = $this->command->getOutput()->createProgressBar($totalReceptions);
        
        try {
            DB::beginTransaction();
            
            for ($i = 0; $i < $totalReceptions; $i += $batchSize) {
                $currentBatchSize = min($batchSize, $totalReceptions - $i);
                
                // Générer les réceptions par lot avec différents types
                $receptions = $this->generateReceptionBatch($currentBatchSize);
                
                // Pour chaque réception, créer les données associées
                foreach ($receptions as $reception) {
                    $this->createAssociatedData($reception);
                }
                
                $progressBar->advance($currentBatchSize);
                
                // Log de progression
                if (($i + $batchSize) % 1000 === 0) {
                    Log::channel('asnec-health')->info("Progression génération réceptions: " . ($i + $batchSize) . "/" . $totalReceptions);
                }
            }
            
            DB::commit();
            $progressBar->finish();
            
            $this->command->newLine();
            $this->command->info("✅ Génération de {$totalReceptions} réceptions terminée avec succès !");
            
            // Statistiques finales
            $this->displayStatistics();
            
        } catch (\Exception $e) {
            DB::rollBack();
            $progressBar->finish();
            
            $this->command->newLine();
            $this->command->error('❌ Erreur lors de la génération des réceptions: ' . $e->getMessage());
            
            Log::channel('asnec-health')->error('Erreur lors de la génération massive de réceptions', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
        }
    }
    
    /**
     * Générer un lot de réceptions avec différents types
     */
    private function generateReceptionBatch($batchSize): array
    {
        $receptions = [];
        
        for ($i = 0; $i < $batchSize; $i++) {
            // Répartition réaliste des types de réception
            $receptionType = $this->getReceptionType();
            
            switch ($receptionType) {
                case 'consultation':
                    $receptions[] = Reception::factory()->consultation()->create();
                    break;
                case 'urgence':
                    $receptions[] = Reception::factory()->urgence()->create();
                    break;
                case 'suivi':
                    $receptions[] = Reception::factory()->enfant()->create();
                    break;
                case 'avec_contact':
                    $receptions[] = Reception::factory()->avecPersonneContact()->create();
                    break;
                default:
                    $receptions[] = Reception::factory()->create();
            }
        }
        
        return $receptions;
    }
    
    /**
     * Obtenir un type de réception aléatoire avec distribution réaliste
     */
    private function getReceptionType(): string
    {
        $types = [
            'consultation' => 50,    // 50% de consultations normales
            'urgence' => 15,         // 15% d'urgences
            'suivi' => 20,           // 20% de suivis
            'avec_contact' => 10,    // 10% avec personne de contact
            'normal' => 5,           // 5% normales
        ];
        
        $random = rand(1, 100);
        $cumulative = 0;
        
        foreach ($types as $type => $percentage) {
            $cumulative += $percentage;
            if ($random <= $cumulative) {
                return $type;
            }
        }
        
        return 'normal'; // Par défaut
    }
    
    /**
     * Créer les données associées à une réception
     */
    private function createAssociatedData(Reception $reception): void
    {
        // Créer une admission pour chaque réception
        Admission::create([
            'patient_id' => $reception->patient_id,
            'reception_id' => $reception->id,
            'department_id' => $reception->department_id,
            'date_entree' => $reception->date_reception,
            'type_admission' => $this->getRandomAdmissionType(),
            'created_by' => $reception->created_by,
        ]);
        
        // TODO: Ajouter la création de factures une fois la structure vérifiée
        // Pour l'instant, on se concentre sur les réceptions et admissions
        
        // Marquer certaines réceptions comme traitées (30%)
        if (rand(1, 100) <= 30) {
            $reception->update([
                'traite' => true,
                'date_traite' => $this->faker->dateTimeBetween('-30 days', 'now'),
                'traite_by' => User::inRandomOrder()->first()?->id,
                'updated_by' => User::inRandomOrder()->first()?->id,
            ]);
        }
        
        // Archiver quelques réceptions (5%)
        if (rand(1, 100) <= 5) {
            $reception->update([
                'is_archived' => true,
                'archived_by' => User::inRandomOrder()->first()?->id,
                'date_archivage' => $this->faker->dateTimeBetween('-30 days', 'now'),
                'raison_archivage' => $this->faker->randomElement([
                    'Traitement terminé', 'Annulation patient', 'Erreur de saisie', 'Doublon', 'Autre'
                ]),
            ]);
        }
    }
    
    /**
     * Obtenir un type d'admission aléatoire
     */
    private function getRandomAdmissionType(): string
    {
        return $this->faker->randomElement(['Ordinaire', 'Hospitalisation']);
    }
    
    /**
     * Obtenir un statut de facture aléatoire
     */
    private function getRandomFactureStatus(): string
    {
        return $this->faker->randomElement(['EN', 'PA', 'AN']); // En attente, Payée, Annulée
    }
    
    /**
     * Afficher les statistiques de génération
     */
    private function displayStatistics(): void
    {
        $this->command->newLine();
        $this->command->info('📊 Statistiques de génération des réceptions:');
        
        $totalReceptions = Reception::count();
        $receptionsUrgence = Reception::where('urgence', true)->count();
        $receptionsTraitees = Reception::where('traite', true)->count();
        $receptionsArchivees = Reception::where('is_archived', true)->count();
        $receptionsAvecContact = Reception::whereNotNull('nom_personne_contact')->count();
        
        $this->command->line("   • Total réceptions: {$totalReceptions}");
        $this->command->line("   • Réceptions urgence: {$receptionsUrgence}");
        $this->command->line("   • Réceptions traitées: {$receptionsTraitees}");
        $this->command->line("   • Réceptions archivées: {$receptionsArchivees}");
        $this->command->line("   • Réceptions avec contact: {$receptionsAvecContact}");
        
        // Répartition par type de réception
        $typesReception = Reception::selectRaw('type_reception, COUNT(*) as count')
            ->groupBy('type_reception')
            ->orderBy('count', 'desc')
            ->get();
            
        $this->command->line("   • Répartition par type de réception:");
        foreach ($typesReception as $type) {
            $percentage = round(($type->count / $totalReceptions) * 100, 1);
            $this->command->line("     - {$type->type_reception}: {$type->count} ({$percentage}%)");
        }
        
        // Répartition par statut
        $statuts = Reception::selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->orderBy('count', 'desc')
            ->get();
            
        $this->command->line("   • Répartition par statut:");
        foreach ($statuts as $statut) {
            $statusName = $this->getStatusName($statut->status);
            $percentage = round(($statut->count / $totalReceptions) * 100, 1);
            $this->command->line("     - {$statusName}: {$statut->count} ({$percentage}%)");
        }
        
        // Statistiques des admissions créées
        $totalAdmissions = Admission::count();
        $this->command->line("   • Total admissions créées: {$totalAdmissions}");
        
        // Statistiques des factures créées
        $totalFactures = Facture::count();
        $this->command->line("   • Total factures existantes: {$totalFactures}");
    }
    
    /**
     * Obtenir le nom du statut
     */
    private function getStatusName($status): string
    {
        return match($status) {
            'AC' => 'Actif',
            'NC' => 'Non conforme',
            default => 'Inconnu'
        };
    }
    
    /**
     * Propriété faker pour les méthodes privées
     */
    private $faker;
    
    public function __construct()
    {
        $this->faker = \Faker\Factory::create('fr_FR');
    }
}