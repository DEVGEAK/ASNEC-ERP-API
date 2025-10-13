<?php

namespace Asnec\Consultations\Database\Seeders;

use Asnec\Consultations\App\Models\Consultation;
use Asnec\Consultations\App\Models\ParametreVitaux;
use Asnec\Consultations\App\Models\PrescriptionSoin;
use Asnec\Consultations\App\Models\PrescriptionExamen;
use Asnec\Consultations\App\Models\Ordonnance;
use Asnec\Consultations\App\Models\MedicamentPrescrit;
use Asnec\Consultations\App\Models\SoinPrescrit;
use Asnec\Consultations\App\Models\ExamenPrescrit;
use Asnec\Consultations\App\Models\DiagnostiqueConsultation;
use Asnec\Consultations\App\Models\HypotheseConsultation;
use Asnec\Consultations\App\Models\PlainteConsultation;
use Asnec\Consultations\App\Models\SymptomeConsultation;
use Asnec\Raa\App\Models\Patient;
use Asnec\Raa\App\Models\Reception;
use Asnec\Referentiels\App\Models\Department;
use Asnec\Referentiels\App\Models\Pathologie;
use Asnec\Referentiels\App\Models\Symptome;
use Asnec\Referentiels\App\Models\Plainte;
use Asnec\Referentiels\App\Models\Prestation;
use App\Models\Agent;
use Asnec\Users\App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Faker\Factory as Faker;

class MassConsultationSeeder extends Seeder
{
    protected $count = 100;
    protected $batchSize = 20;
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
        
        // Vérifier qu'il y a des utilisateurs
        if (\Asnec\Users\App\Models\User::count() === 0) {
            $this->command->error('Aucun utilisateur trouvé. Veuillez d\'abord exécuter UserSeeder.');
            return;
        }

        // Vérifier qu'il y a des agents
        if (\App\Models\Agent::count() === 0) {
            $this->command->error('Aucun agent trouvé. Veuillez d\'abord créer des agents.');
            return;
        }

        // Vérifier qu'il y a des patients
        if (\Asnec\Raa\App\Models\Patient::count() === 0) {
            $this->command->error('Aucun patient trouvé. Veuillez d\'abord générer des patients.');
            return;
        }

        // Vérifier qu'il y a des réceptions
        if (\Asnec\Raa\App\Models\Reception::count() === 0) {
            $this->command->error('Aucune réception trouvée. Veuillez d\'abord générer des réceptions.');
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
                
                // Générer les consultations par lot
                for ($j = 0; $j < $currentBatchSize; $j++) {
                    $this->createConsultationWithData();
                    $progressBar->advance();
                }
                
                // Log de progression
                if (($i + $batchSize) % 50 === 0) {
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
     * Créer une consultation complète avec toutes ses données
     */
    private function createConsultationWithData(): void
    {
        // 1. Récupérer des données aléatoires
        $agent = Agent::inRandomOrder()->first();
        $patient = Patient::inRandomOrder()->first();
        $reception = Reception::inRandomOrder()->first();
        $department = Department::inRandomOrder()->first();
        
        // 2. Créer la consultation
        $consultation = Consultation::create([
            'date_cons' => $this->faker->dateTimeBetween('-30 days', 'now'),
            'observations' => $this->faker->optional(0.8)->paragraph(3),
            'type' => $this->faker->randomElement(['consultation', 'suivi']),
            'department_id' => $department->id,
            'agent_id' => $agent->id,
            'patient_id' => $patient->id,
            'reception_id' => $reception->id,
            'created_by' => User::inRandomOrder()->first()->id,
            'conclusion' => $this->faker->optional(0.7)->paragraph(2),
            'parent_id' => null, // Pour l'instant, pas de consultations de suivi
            'conclusion_patient_id' => null,
        ]);

        // 3. Créer les paramètres vitaux
        $this->createParametresVitaux($consultation);

        // 4. Créer les plaintes
        $this->createPlaintes($consultation);

        // 5. Créer les symptômes
        $this->createSymptomes($consultation);

        // 6. Créer les diagnostiques
        $this->createDiagnostiques($consultation);

        // 7. Créer les hypothèses
        $this->createHypotheses($consultation);

        // 8. Créer les prescriptions de soins
        $this->createPrescriptionSoins($consultation, $agent, $reception);

        // 9. Créer les prescriptions d'examens
        $this->createPrescriptionExamens($consultation, $agent, $reception);

        // 10. Créer les ordonnances
        $this->createOrdonnances($consultation, $agent, $reception);
    }
    
    /**
     * Créer les paramètres vitaux
     */
    private function createParametresVitaux(Consultation $consultation): void
    {
        if ($this->faker->boolean(85)) { // 85% de chance d'avoir des paramètres vitaux
            ParametreVitaux::create([
                'consultation_id' => $consultation->id,
                'temperature' => $this->faker->randomFloat(1, 36.0, 39.5),
                'tension_arterielle' => $this->faker->randomFloat(1, 90.0, 180.0),
                'frequence_cardiaque' => $this->faker->randomFloat(1, 60.0, 120.0),
                'respiration' => $this->faker->randomFloat(1, 12.0, 25.0),
                'poids' => $this->faker->randomFloat(1, 40.0, 120.0),
                'taille' => $this->faker->randomFloat(1, 140.0, 200.0),
                'perimetre_cranien' => $this->faker->optional(0.3)->randomFloat(1, 50.0, 60.0),
                'perimetre_thoracique' => $this->faker->optional(0.3)->randomFloat(1, 80.0, 120.0),
                'perimetre_brachial' => $this->faker->optional(0.3)->randomFloat(1, 20.0, 35.0),
                'perimetre_abdominal' => $this->faker->optional(0.3)->randomFloat(1, 70.0, 110.0),
                'created_by' => $consultation->created_by,
            ]);
        }
    }
    
    /**
     * Créer les plaintes
     */
    private function createPlaintes(Consultation $consultation): void
    {
        $plaintes = Plainte::inRandomOrder()->limit(rand(1, 3))->get();
        
        foreach ($plaintes as $plainte) {
            PlainteConsultation::create([
                'consultation_id' => $consultation->id,
                'plainte_id' => $plainte->id,
                'created_by' => $consultation->created_by,
            ]);
        }
    }
    
    /**
     * Créer les symptômes
     */
    private function createSymptomes(Consultation $consultation): void
    {
        $symptomes = Symptome::inRandomOrder()->limit(rand(1, 4))->get();
        
        foreach ($symptomes as $symptome) {
            SymptomeConsultation::create([
                'consultation_id' => $consultation->id,
                'symptome_id' => $symptome->id,
                'created_by' => $consultation->created_by,
            ]);
        }
    }
    
    /**
     * Créer les diagnostiques
     */
    private function createDiagnostiques(Consultation $consultation): void
    {
        $pathologies = Pathologie::inRandomOrder()->limit(rand(1, 2))->get();
        
        foreach ($pathologies as $pathologie) {
            DiagnostiqueConsultation::create([
                'consultation_id' => $consultation->id,
                'pathologie_id' => $pathologie->id,
                'created_by' => $consultation->created_by,
            ]);
        }
    }
    
    /**
     * Créer les hypothèses
     */
    private function createHypotheses(Consultation $consultation): void
    {
        $pathologies = Pathologie::inRandomOrder()->limit(rand(1, 3))->get();
        
        foreach ($pathologies as $pathologie) {
            HypotheseConsultation::create([
                'consultation_id' => $consultation->id,
                'pathologie_id' => $pathologie->id,
                'created_by' => $consultation->created_by,
            ]);
        }
    }
    
    /**
     * Créer les prescriptions de soins
     */
    private function createPrescriptionSoins(Consultation $consultation, Agent $agent, Reception $reception): void
    {
        if ($this->faker->boolean(70)) { // 70% de chance d'avoir des prescriptions de soins
            $prescriptionSoin = PrescriptionSoin::create([
                'consultation_id' => $consultation->id,
                'code' => 'PS-' . time() . '-' . $consultation->id,
                'prescripteur_id' => $agent->id,
                'reception_id' => $reception->id,
                'date_prescription' => $consultation->date_cons,
                'instructions' => $this->faker->optional(0.8)->paragraph(2),
                'niveau_priorite' => $this->faker->randomElement(['NORMAL', 'URGENT', 'TRES_URGENT']),
                'created_by' => $consultation->created_by,
            ]);

            // Créer les soins prescrits
            $prestations = Prestation::inRandomOrder()->limit(rand(1, 3))->get();
            foreach ($prestations as $prestation) {
                SoinPrescrit::create([
                    'prescription_soin_id' => $prescriptionSoin->id,
                    'prestation_id' => $prestation->id,
                    'instruction_specifique' => $this->faker->optional(0.6)->sentence(),
                    'frequence_par_jour' => $this->faker->optional(0.7)->numberBetween(1, 4),
                    'duree_jours' => $this->faker->optional(0.8)->numberBetween(3, 14),
                    'created_by' => $consultation->created_by,
                ]);
            }
        }
    }
    
    /**
     * Créer les prescriptions d'examens
     */
    private function createPrescriptionExamens(Consultation $consultation, Agent $agent, Reception $reception): void
    {
        if ($this->faker->boolean(60)) { // 60% de chance d'avoir des prescriptions d'examens
            $prescriptionExamen = PrescriptionExamen::create([
                'consultation_id' => $consultation->id,
                'code' => 'PE-' . time() . '-' . $consultation->id,
                'prescripteur_id' => $agent->id,
                'reception_id' => $reception->id,
                'date_prescription' => $consultation->date_cons,
                'renseignements_cliniques' => $this->faker->optional(0.7)->paragraph(2),
                'diagnostic_provisoire' => $this->faker->optional(0.6)->sentence(),
                'traitement_en_cours' => $this->faker->optional(0.5)->sentence(),
                'niveau_priorite' => $this->faker->randomElement(['NORMAL', 'URGENT', 'TRES_URGENT']),
                'created_by' => $consultation->created_by,
            ]);

            // Créer les examens prescrits
            $prestations = Prestation::inRandomOrder()->limit(rand(1, 4))->get();
            foreach ($prestations as $prestation) {
                ExamenPrescrit::create([
                    'prescription_examen_id' => $prescriptionExamen->id,
                    'prestation_id' => $prestation->id,
                    'created_by' => $consultation->created_by,
                ]);
            }
        }
    }
    
    /**
     * Créer les ordonnances
     */
    private function createOrdonnances(Consultation $consultation, Agent $agent, Reception $reception): void
    {
        if ($this->faker->boolean(80)) { // 80% de chance d'avoir des ordonnances
            $ordonnance = Ordonnance::create([
                'consultation_id' => $consultation->id,
                'code' => 'ORD-' . time() . '-' . $consultation->id,
                'prescripteur_id' => $agent->id,
                'reception_id' => $reception->id,
                'date_prescription' => $consultation->date_cons,
                'recommandations' => $this->faker->optional(0.7)->paragraph(2),
                'type_ordonnance' => $this->faker->randomElement(['STANDARD', 'RENOUVELABLE', 'EXCEPTION']),
                'duree_validite_jours' => $this->faker->numberBetween(7, 30),
                'created_by' => $consultation->created_by,
            ]);

            // Créer les médicaments prescrits
            $prestations = Prestation::inRandomOrder()->limit(rand(1, 5))->get();
            foreach ($prestations as $prestation) {
                MedicamentPrescrit::create([
                    'ordonnance_id' => $ordonnance->id,
                    'prestation_id' => $prestation->id,
                    'posologie' => $this->faker->sentence(),
                    'quantite' => $this->faker->numberBetween(1, 10),
                    'duree_jours' => $this->faker->optional(0.8)->numberBetween(5, 21),
                    'voie_administration' => $this->faker->randomElement(['ORALE', 'IV', 'IM', 'SC', 'TOPICALE']),
                    'instruction_particuliere' => $this->faker->optional(0.4)->sentence(),
                    'substitution_autorisee' => $this->faker->boolean(80),
                    'created_by' => $consultation->created_by,
                ]);
            }
        }
    }

    /**
     * Afficher les statistiques de génération
     */
    private function displayStatistics(): void
    {
        $this->command->newLine();
        $this->command->info('📊 Statistiques de génération:');
        
        $totalConsultations = Consultation::count();
        $consultationsAvecParametres = ParametreVitaux::count();
        $totalPrescriptionsSoins = PrescriptionSoin::count();
        $totalPrescriptionsExamens = PrescriptionExamen::count();
        $totalOrdonnances = Ordonnance::count();
        $totalMedicaments = MedicamentPrescrit::count();
        $totalSoins = SoinPrescrit::count();
        $totalExamens = ExamenPrescrit::count();
        $totalDiagnostiques = DiagnostiqueConsultation::count();
        $totalHypotheses = HypotheseConsultation::count();
        $totalPlaintes = PlainteConsultation::count();
        $totalSymptomes = SymptomeConsultation::count();
        
        $this->command->line("   • Total consultations: {$totalConsultations}");
        $this->command->line("   • Consultations avec paramètres vitaux: {$consultationsAvecParametres}");
        $this->command->line("   • Total prescriptions de soins: {$totalPrescriptionsSoins}");
        $this->command->line("   • Total prescriptions d'examens: {$totalPrescriptionsExamens}");
        $this->command->line("   • Total ordonnances: {$totalOrdonnances}");
        $this->command->line("   • Total médicaments prescrits: {$totalMedicaments}");
        $this->command->line("   • Total soins prescrits: {$totalSoins}");
        $this->command->line("   • Total examens prescrits: {$totalExamens}");
        $this->command->line("   • Total diagnostiques: {$totalDiagnostiques}");
        $this->command->line("   • Total hypothèses: {$totalHypotheses}");
        $this->command->line("   • Total plaintes: {$totalPlaintes}");
        $this->command->line("   • Total symptômes: {$totalSymptomes}");
        
        // Statistiques des types de consultations
        $typesConsultations = Consultation::selectRaw('type, COUNT(*) as count')
            ->groupBy('type')
            ->orderBy('count', 'desc')
            ->get();
            
        $this->command->line("   • Répartition par type de consultation:");
        foreach ($typesConsultations as $type) {
            $percentage = round(($type->count / $totalConsultations) * 100, 1);
            $this->command->line("     - {$type->type}: {$type->count} ({$percentage}%)");
        }
        
        // Statistiques des niveaux de priorité
        $prioritesSoins = PrescriptionSoin::selectRaw('niveau_priorite, COUNT(*) as count')
            ->groupBy('niveau_priorite')
            ->orderBy('count', 'desc')
            ->get();
            
        $this->command->line("   • Répartition par niveau de priorité (soins):");
        foreach ($prioritesSoins as $priorite) {
            $percentage = round(($priorite->count / $totalPrescriptionsSoins) * 100, 1);
            $this->command->line("     - {$priorite->niveau_priorite}: {$priorite->count} ({$percentage}%)");
        }
        
        // Statistiques des voies d'administration
        $voiesAdmin = MedicamentPrescrit::selectRaw('voie_administration, COUNT(*) as count')
            ->groupBy('voie_administration')
            ->orderBy('count', 'desc')
            ->get();
            
        $this->command->line("   • Répartition par voie d'administration:");
        foreach ($voiesAdmin as $voie) {
            $percentage = round(($voie->count / $totalMedicaments) * 100, 1);
            $this->command->line("     - {$voie->voie_administration}: {$voie->count} ({$percentage}%)");
        }
    }
}