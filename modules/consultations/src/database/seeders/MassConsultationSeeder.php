<?php

namespace Asnec\Consultations\Database\Seeders;

use Asnec\Consultations\App\Models\Consultation;
use Asnec\Consultations\App\Models\ParametreVitaux;
use Asnec\Consultations\App\Models\PlainteConsultation;
use Asnec\Consultations\App\Models\SymptomeConsultation;
use Asnec\Consultations\App\Models\DiagnostiqueConsultation;
use Asnec\Consultations\App\Models\PrescriptionSoin;
use Asnec\Consultations\App\Models\SoinPrescrit;
use Asnec\Consultations\App\Models\PrescriptionExamen;
use Asnec\Consultations\App\Models\ExamenPrescrit;
use Asnec\Consultations\App\Models\Ordonnance;
use Asnec\Consultations\App\Models\MedicamentPrescrit;
use Asnec\Raa\App\Models\Patient;
use Asnec\Raa\App\Models\Reception;
use Asnec\Referentiels\App\Models\Department;
use Asnec\Referentiels\App\Models\Plainte;
use Asnec\Referentiels\App\Models\Symptome;
use Asnec\Referentiels\App\Models\Pathologie;
use Asnec\Users\App\Models\User;
use App\Models\Agent;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class MassConsultationSeeder extends Seeder
{
    protected $count = 3000;
    protected $batchSize = 50;
    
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
        // Vérifier qu'il y a des patients, réceptions, agents et départements
        if (Patient::count() === 0) {
            $this->command->error('Aucun patient trouvé. Veuillez d\'abord générer des patients.');
            return;
        }

        if (Reception::count() === 0) {
            $this->command->error('Aucune réception trouvée. Veuillez d\'abord générer des réceptions.');
            return;
        }

        if (Agent::count() === 0) {
            $this->command->error('Aucun agent trouvé. Veuillez d\'abord créer des agents.');
            return;
        }

        if (Department::count() === 0) {
            $this->command->error('Aucun département trouvé. Veuillez d\'abord exécuter DepartmentSeeder.');
            return;
        }

        $this->command->info("Début de la génération de {$this->count} consultations...");
        
        $batchSize = $this->batchSize;
        $totalConsultations = $this->count;
        $progressBar = $this->command->getOutput()->createProgressBar($totalConsultations);
        
        try {
            DB::beginTransaction();
            
            for ($i = 0; $i < $totalConsultations; $i += $batchSize) {
                $currentBatchSize = min($batchSize, $totalConsultations - $i);
                
                // Générer les consultations par lot avec différents types
                $consultations = $this->generateConsultationBatch($currentBatchSize);
                
                // Pour chaque consultation, créer les données associées
                foreach ($consultations as $consultation) {
                    $this->createAssociatedData($consultation);
                }
                
                $progressBar->advance($currentBatchSize);
                
                // Log de progression
                if (($i + $batchSize) % 1000 === 0) {
                    Log::channel('asnec-health')->info("Progression génération consultations: " . ($i + $batchSize) . "/" . $totalConsultations);
                }
            }
            
            DB::commit();
            $progressBar->finish();
            
            $this->command->newLine();
            $this->command->info("✅ Génération de {$totalConsultations} consultations terminée avec succès !");
            
            // Statistiques finales
            $this->displayStatistics();
            
        } catch (\Exception $e) {
            DB::rollBack();
            $progressBar->finish();
            
            $this->command->newLine();
            $this->command->error('❌ Erreur lors de la génération des consultations: ' . $e->getMessage());
            
            Log::channel('asnec-health')->error('Erreur lors de la génération massive de consultations', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
        }
    }
    
    /**
     * Générer un lot de consultations avec différents types
     */
    private function generateConsultationBatch($batchSize): array
    {
        $consultations = [];
        
        for ($i = 0; $i < $batchSize; $i++) {
            // Répartition réaliste des types de consultation
            $consultationType = $this->getConsultationType();
            
            switch ($consultationType) {
                case 'consultation_complete':
                    $consultations[] = Consultation::factory()->complete()->create();
                    break;
                case 'consultation_urgente':
                    $consultations[] = Consultation::factory()->urgente()->create();
                    break;
                case 'suivi':
                    $consultations[] = Consultation::factory()->suivi()->create();
                    break;
                case 'en_cours':
                    $consultations[] = Consultation::factory()->enCours()->create();
                    break;
                case 'aujourd_hui':
                    $consultations[] = Consultation::factory()->aujourdhui()->create();
                    break;
                default:
                    $consultations[] = Consultation::factory()->create();
            }
        }
        
        return $consultations;
    }
    
    /**
     * Obtenir un type de consultation aléatoire avec distribution réaliste
     */
    private function getConsultationType(): string
    {
        $types = [
            'consultation_complete' => 40,    // 40% de consultations complètes
            'consultation_urgente' => 10,     // 10% de consultations urgentes
            'suivi' => 20,                    // 20% de suivis
            'en_cours' => 15,                 // 15% en cours
            'aujourd_hui' => 10,              // 10% d'aujourd'hui
            'normal' => 5,                    // 5% normales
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
     * Créer les données associées à une consultation
     */
    private function createAssociatedData(Consultation $consultation): void
    {
        // Créer les paramètres vitaux (80% de chance)
        if (rand(1, 100) <= 80) {
            $this->createParametreVitaux($consultation);
        }
        
        // Créer les plaintes (90% de chance)
        if (rand(1, 100) <= 90) {
            $this->createPlaintes($consultation);
        }
        
        // TODO: Créer les symptômes (85% de chance) - En attente de correction de la migration
        // if (rand(1, 100) <= 85) {
        //     $this->createSymptomes($consultation);
        // }
        
        // Créer les diagnostics (70% de chance)
        if (rand(1, 100) <= 70) {
            $this->createDiagnostiques($consultation);
        }
        
        // TODO: Créer les prescriptions de soins (60% de chance) - En attente de vérification de la structure
        // if (rand(1, 100) <= 60) {
        //     $this->createPrescriptionSoins($consultation);
        // }
        
        // TODO: Créer les prescriptions d'examens (50% de chance) - En attente de vérification de la structure
        // if (rand(1, 100) <= 50) {
        //     $this->createPrescriptionExamens($consultation);
        // }
        
        // TODO: Créer les ordonnances (75% de chance) - En attente de vérification de la structure
        // if (rand(1, 100) <= 75) {
        //     $this->createOrdonnances($consultation);
        // }
        
        // Marquer certaines consultations comme traitées (60%)
        if (rand(1, 100) <= 60) {
            $consultation->update([
                'statut_reference' => 'traite',
                'updated_by' => User::inRandomOrder()->first()?->id,
            ]);
        }
    }
    
    /**
     * Créer les paramètres vitaux
     */
    private function createParametreVitaux(Consultation $consultation): void
    {
        ParametreVitaux::create([
            'consultation_id' => $consultation->id,
            'tension_arterielle' => $this->faker->randomFloat(1, 8.0, 18.0),
            'frequence_cardiaque' => $this->faker->numberBetween(60, 120),
            'temperature' => $this->faker->randomFloat(1, 36.0, 40.0),
            'poids' => $this->faker->randomFloat(1, 40.0, 120.0),
            'taille' => $this->faker->randomFloat(1, 150.0, 200.0),
            'respiration' => $this->faker->numberBetween(12, 25),
            'perimetre_cranien' => $this->faker->optional(0.3)->numerify('## cm'),
            'perimetre_thoracique' => $this->faker->optional(0.3)->numerify('## cm'),
            'perimetre_brachial' => $this->faker->optional(0.3)->numerify('## cm'),
            'perimetre_abdominal' => $this->faker->optional(0.3)->numerify('## cm'),
            'created_by' => $consultation->created_by,
        ]);
    }
    
    /**
     * Créer les plaintes
     */
    private function createPlaintes(Consultation $consultation): void
    {
        // Créer 1 à 3 plaintes par consultation
        $nombrePlaintes = rand(1, 3);
        
        for ($i = 0; $i < $nombrePlaintes; $i++) {
            PlainteConsultation::create([
                'consultation_id' => $consultation->id,
                'plainte_id' => Plainte::inRandomOrder()->first()?->id,
                'created_by' => $consultation->created_by,
            ]);
        }
    }
    
    /**
     * Créer les symptômes
     */
    private function createSymptomes(Consultation $consultation): void
    {
        // Créer 1 à 4 symptômes par consultation
        $nombreSymptomes = rand(1, 4);
        
        for ($i = 0; $i < $nombreSymptomes; $i++) {
            SymptomeConsultation::create([
                'consultation_id' => $consultation->id,
                'symptome_id' => Symptome::inRandomOrder()->first()?->id,
                'created_by' => $consultation->created_by,
            ]);
        }
    }
    
    /**
     * Créer les diagnostics
     */
    private function createDiagnostiques(Consultation $consultation): void
    {
        // Créer 1 à 2 diagnostics par consultation
        $nombreDiagnostiques = rand(1, 2);
        
        for ($i = 0; $i < $nombreDiagnostiques; $i++) {
            DiagnostiqueConsultation::create([
                'consultation_id' => $consultation->id,
                'pathologie_id' => Pathologie::inRandomOrder()->first()?->id,
                'created_by' => $consultation->created_by,
            ]);
        }
    }
    
    /**
     * Créer les prescriptions de soins
     */
    private function createPrescriptionSoins(Consultation $consultation): void
    {
        // Créer 1 à 3 prescriptions de soins par consultation
        $nombrePrescriptions = rand(1, 3);
        
        for ($i = 0; $i < $nombrePrescriptions; $i++) {
            PrescriptionSoin::create([
                'consultation_id' => $consultation->id,
                'libelle' => $this->faker->randomElement([
                    'Pansement', 'Injection', 'Perfusion', 'Massage', 'Kinésithérapie',
                    'Repos au lit', 'Surveillance', 'Soins de plaie'
                ]),
                'created_by' => $consultation->created_by,
            ]);
        }
    }
    
    /**
     * Créer les prescriptions d'examens
     */
    private function createPrescriptionExamens(Consultation $consultation): void
    {
        // Créer 1 à 2 prescriptions d'examens par consultation
        $nombrePrescriptions = rand(1, 2);
        
        for ($i = 0; $i < $nombrePrescriptions; $i++) {
            PrescriptionExamen::create([
                'consultation_id' => $consultation->id,
                'libelle' => $this->faker->randomElement([
                    'Radiographie', 'Échographie', 'Scanner', 'IRM', 'Prise de sang',
                    'Analyse d\'urine', 'ECG', 'Mammographie'
                ]),
                'created_by' => $consultation->created_by,
            ]);
        }
    }
    
    /**
     * Créer les ordonnances (nouvelle structure parent-enfant)
     */
    private function createOrdonnances(Consultation $consultation): void
    {
        // Créer une ordonnance par consultation avec 1 à 4 médicaments
        $ordonnance = Ordonnance::create([
            'code' => 'ORD-' . time() . '-' . $consultation->id . '-' . rand(1000, 9999),
            'consultation_id' => $consultation->id,
            'prescripteur_id' => $consultation->agent_id,
            'reception_id' => $consultation->reception_id,
            'date_prescription' => $consultation->date_cons,
            'recommandations' => $this->faker->optional()->sentence(),
            'type_ordonnance' => $this->faker->randomElement(['STANDARD', 'RENOUVELABLE', 'EXCEPTION']),
            'duree_validite_jours' => $this->faker->randomElement([30, 60, 90]),
            'created_by' => $consultation->created_by,
        ]);

        // Créer 1 à 4 médicaments prescrits
        $nombreMedicaments = rand(1, 4);

        // Récupérer des prestations de type INTRANT (médicaments)
        $prestationsMedicaments = \Asnec\Referentiels\App\Models\Prestation::where('tag', 'INTRANT')
            ->inRandomOrder()
            ->limit($nombreMedicaments)
            ->pluck('id');

        foreach ($prestationsMedicaments as $prestationId) {
            MedicamentPrescrit::create([
                'ordonnance_id' => $ordonnance->id,
                'prestation_id' => $prestationId,
                'posologie' => $this->faker->randomElement([
                    '1 comprimé 3 fois par jour', '2 comprimés matin et soir',
                    '1 gélule au coucher', '1 cuillère à café 2 fois par jour',
                    '1 comprimé si nécessaire', '1 comprimé avant chaque repas'
                ]),
                'quantite' => $this->faker->numberBetween(1, 30),
                'duree_jours' => $this->faker->randomElement([7, 14, 21, 30]),
                'voie_administration' => $this->faker->randomElement(['ORALE', 'IV', 'IM', 'TOPICALE']),
                'substitution_autorisee' => $this->faker->boolean(70),
                'created_by' => $consultation->created_by,
            ]);
        }
    }
    
    /**
     * Afficher les statistiques de génération
     */
    private function displayStatistics(): void
    {
        $this->command->newLine();
        $this->command->info('📊 Statistiques de génération des consultations:');
        
        $totalConsultations = Consultation::count();
        $consultationsUrgentes = Consultation::whereHas('reception', function($q) {
            $q->where('urgence', true);
        })->count();
        $consultationsTraitees = Consultation::where('statut_reference', 'traite')->count();
        $consultationsNonTraitees = Consultation::where('statut_reference', 'non_traite')->count();
        $consultationsSuivi = Consultation::where('type', 'suivi')->count();
        $consultationsComplete = Consultation::whereNotNull('conclusion')->count();
        
        $this->command->line("   • Total consultations: {$totalConsultations}");
        $this->command->line("   • Consultations urgentes: {$consultationsUrgentes}");
        $this->command->line("   • Consultations traitées: {$consultationsTraitees}");
        $this->command->line("   • Consultations non traitées: {$consultationsNonTraitees}");
        $this->command->line("   • Consultations de suivi: {$consultationsSuivi}");
        $this->command->line("   • Consultations avec conclusion: {$consultationsComplete}");
        
        // Répartition par type
        $types = Consultation::selectRaw('type, COUNT(*) as count')
            ->groupBy('type')
            ->orderBy('count', 'desc')
            ->get();
            
        $this->command->line("   • Répartition par type:");
        foreach ($types as $type) {
            $percentage = round(($type->count / $totalConsultations) * 100, 1);
            $this->command->line("     - {$type->type}: {$type->count} ({$percentage}%)");
        }
        
        // Répartition par statut
        $statuts = Consultation::selectRaw('statut_reference, COUNT(*) as count')
            ->groupBy('statut_reference')
            ->orderBy('count', 'desc')
            ->get();
            
        $this->command->line("   • Répartition par statut:");
        foreach ($statuts as $statut) {
            $percentage = round(($statut->count / $totalConsultations) * 100, 1);
            $this->command->line("     - {$statut->statut_reference}: {$statut->count} ({$percentage}%)");
        }
        
        // Statistiques des données associées
        $totalParametres = ParametreVitaux::count();
        $totalPlaintes = PlainteConsultation::count();
        $totalSymptomes = SymptomeConsultation::count();
        $totalDiagnostiques = DiagnostiqueConsultation::count();
        $totalOrdonnances = Ordonnance::count();
        $totalMedicaments = MedicamentPrescrit::count();
        
        $this->command->line("   • Données associées créées:");
        $this->command->line("     - Paramètres vitaux: {$totalParametres}");
        $this->command->line("     - Plaintes: {$totalPlaintes}");
        $this->command->line("     - Symptômes: {$totalSymptomes}");
        $this->command->line("     - Diagnostics: {$totalDiagnostiques}");
        $this->command->line("     - Ordonnances: {$totalOrdonnances}");
        $this->command->line("     - Médicaments prescrits: {$totalMedicaments}");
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