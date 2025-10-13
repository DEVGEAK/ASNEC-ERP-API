<?php

namespace Asnec\Raa\Database\Seeders;

use App\Models\Personne;
use Asnec\Raa\App\Models\Patient;
use Asnec\Raa\App\Models\TypePatient;
use Asnec\Raa\App\Models\Assurance;
use Asnec\Raa\App\Models\PatientAssurance;
use Asnec\Raa\App\Models\AssurancePrestation;
use Asnec\Raa\App\Models\InfosSanitairePatient\InformationSanitaire;
use Asnec\Raa\App\Models\HistoriqueCreateEdit;
use Asnec\Referentiels\App\Models\Profession;
use Asnec\Referentiels\App\Models\Prestation;
use Asnec\Referentiels\App\Models\Department;
use Asnec\Users\App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Faker\Factory as Faker;

class MassPatientSeeder extends Seeder
{
    protected $count = 10000;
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
        // Vérifier qu'il y a des utilisateurs et des professions
        if (\Asnec\Users\App\Models\User::count() === 0) {
            $this->command->error('Aucun utilisateur trouvé. Veuillez d\'abord exécuter UserSeeder.');
            return;
        }

        if (Profession::count() === 0) {
            $this->command->error('Aucune profession trouvée. Veuillez d\'abord exécuter ProfessionSeeder.');
            return;
        }

        // Vérifier les prestations
        $prestationsCount = \Asnec\Referentiels\App\Models\Prestation::count();
        if ($prestationsCount === 0) {
            $this->command->warn('⚠️  Aucune prestation trouvée. Les taux par prestation ne seront pas générés.');
            $this->command->info('   💡 Pour générer des prestations : php artisan categories-prestations:generate --prestations=100');
        } else {
            $this->command->info("   ✅ {$prestationsCount} prestations trouvées");
        }

        $this->command->info("Début de la génération de {$this->count} patients...");
        
        $batchSize = $this->batchSize;
        $totalPatients = $this->count;
        $progressBar = $this->command->getOutput()->createProgressBar($totalPatients);
        
        try {
            DB::beginTransaction();
            
            for ($i = 0; $i < $totalPatients; $i += $batchSize) {
                $currentBatchSize = min($batchSize, $totalPatients - $i);
                
                // Générer les patients par lot
                $patients = Patient::factory($currentBatchSize)->create();
                
                // Pour chaque patient, créer les données associées
                foreach ($patients as $patient) {
                    // Créer le type patient et ses données associées
                    $this->createPatientTypeAndData($patient);
                    
                    // Créer l'historique de création
                    $this->createHistoriqueCreateEdit($patient);
                }
                
                $progressBar->advance($currentBatchSize);
                
                // Log de progression
                if (($i + $batchSize) % 1000 === 0) {
                    Log::channel('asnec-health')->info("Progression génération patients: " . ($i + $batchSize) . "/" . $totalPatients);
                }
            }
            
            DB::commit();
            $progressBar->finish();
            
            $this->command->newLine();
            $this->command->info("✅ Génération de {$totalPatients} patients terminée avec succès !");
            
            // Statistiques finales
            $this->displayStatistics();
            
        } catch (\Exception $e) {
            DB::rollBack();
            $progressBar->finish();
            
            $this->command->newLine();
            $this->command->error('❌ Erreur lors de la génération des patients: ' . $e->getMessage());
            
            Log::channel('asnec-health')->error('Erreur lors de la génération massive de patients', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
        }
    }
    
    /**
     * Créer le type de patient et ses données associées
     */
    private function createPatientTypeAndData(Patient $patient): void
    {
        $typePatient = $this->getRandomTypePatient();
        
        // Créer le TypePatient
        $type = TypePatient::create([
            'type' => $typePatient,
            'date_debut' => now(),
            'patient_id' => $patient->id,
            'created_by' => User::inRandomOrder()->first()->id,
        ]);
        
        // Créer les informations sanitaires
        InformationSanitaire::create([
            'patient_id' => $patient->id,
        ]);
        
        // Si le patient est assuré, créer les données d'assurance
        if ($typePatient === 'assuré') {
            $this->createAssuranceData($patient, $type);
        }
    }
    
    /**
     * Créer les données d'assurance pour un patient assuré
     */
    private function createAssuranceData(Patient $patient, TypePatient $typePatient): void
    {
        // Déterminer si l'assurance a un taux global ou par prestation
        $hasTauxGlobal = $this->faker->boolean(60); // 60% de chance d'avoir un taux global
        
        // Déterminer si l'assurance est active (simulation basée sur une probabilité)
        $isActive = $this->faker->boolean(85); // 85% de chance d'être active
        
        // Créer l'assurance
        $assurance = Assurance::create([
            'name' => $this->getRandomAssuranceName(),
            'numero_assurance' => $this->generateAssuranceNumber(),
            'assureur_id' => Department::inRandomOrder()->first()?->id,
            'patient_id' => $patient->id,
            'taux' => $hasTauxGlobal ? $this->faker->randomFloat(2, 50, 90) : null,
            'is_active' => $isActive,
            'taux_globale' => $hasTauxGlobal,
            'created_by' => $typePatient->created_by,
            'type_patient_id' => $typePatient->id,
        ]);
        
        // Créer la liaison patient-assurance
        PatientAssurance::create([
            'patient_id' => $patient->id,
            'assurance_id' => $assurance->id,
        ]);
        
        // Si l'assurance n'a pas de taux global, créer les taux par prestation
        if (!$hasTauxGlobal) {
            $this->createAssurancePrestations($assurance);
        }
    }
    
    /**
     * Créer les taux par prestation pour une assurance
     */
    private function createAssurancePrestations(Assurance $assurance): void
    {
        // Récupérer quelques prestations aléatoires (entre 5 et 15 prestations)
        $prestations = Prestation::inRandomOrder()->limit(rand(5, 15))->get();
        
        // Si aucune prestation n'est disponible, ne pas créer de taux par prestation
        if ($prestations->isEmpty()) {
            return;
        }
        
        foreach ($prestations as $prestation) {
            AssurancePrestation::create([
                'assurance_id' => $assurance->id,
                'prestation_id' => $prestation->id,
                'taux' => $this->getRandomTauxByPrestationType($prestation),
            ]);
        }
    }
    
    /**
     * Obtenir un nom d'assurance aléatoire
     */
    private function getRandomAssuranceName(): string
    {
        $assurances = [
            'CNPS', 'MGPAT', 'CNAMGS', 'ASSUR-IVOIRE', 'SAHAM ASSURANCE', 
            'AXA ASSURANCE', 'SUNU ASSURANCE', 'NSIA ASSURANCE', 'ALLIANZ',
            'COLINA', 'MAACIF', 'GROUPAMA', 'GRAS SAVOYE'
        ];
        
        return $this->faker->randomElement($assurances);
    }
    
    /**
     * Générer un numéro d'assurance unique
     */
    private function generateAssuranceNumber(): string
    {
        return 'ASS' . $this->faker->unique()->numerify('######');
    }
    
    /**
     * Obtenir un taux aléatoire selon le type de prestation
     * Inspiré de la logique métier réelle des assurances
     */
    private function getRandomTauxByPrestationType($prestation): float
    {
        // Taux selon le type de prestation (simulation basée sur le nom)
        $prestationName = strtolower($prestation->name ?? 'consultation');
        
        // Logique inspirée du PatientService : taux variables selon le type de prestation
        if (str_contains($prestationName, 'consultation') || str_contains($prestationName, 'consultation')) {
            return $this->faker->randomFloat(2, 70, 90); // Consultations bien couvertes
        } elseif (str_contains($prestationName, 'hospitalisation') || str_contains($prestationName, 'hospitalisation')) {
            return $this->faker->randomFloat(2, 85, 100); // Hospitalisation très bien couverte
        } elseif (str_contains($prestationName, 'chirurgie') || str_contains($prestationName, 'chirurgie')) {
            return $this->faker->randomFloat(2, 80, 95); // Chirurgie bien couverte
        } elseif (str_contains($prestationName, 'examen') || str_contains($prestationName, 'examen') || str_contains($prestationName, 'laboratoire')) {
            return $this->faker->randomFloat(2, 60, 85); // Examens moyennement couverts
        } elseif (str_contains($prestationName, 'medicament') || str_contains($prestationName, 'pharmacie') || str_contains($prestationName, 'médicament')) {
            return $this->faker->randomFloat(2, 40, 80); // Médicaments moins bien couverts
        } elseif (str_contains($prestationName, 'urgence') || str_contains($prestationName, 'urgent')) {
            return $this->faker->randomFloat(2, 90, 100); // Urgences très bien couvertes
        } elseif (str_contains($prestationName, 'prevention') || str_contains($prestationName, 'prévention')) {
            return $this->faker->randomFloat(2, 50, 70); // Prévention moyennement couverte
        } else {
            return $this->faker->randomFloat(2, 50, 80); // Taux par défaut
        }
    }
    
    /**
     * Obtenir un type de patient aléatoire avec distribution réaliste
     */
    private function getRandomTypePatient(): string
    {
        $types = [
            'standard' => 50,    // 50% de patients standard
            'abonné' => 25,      // 25% de patients abonnés
            'assuré' => 20,      // 20% de patients assurés
            'indigene' => 5,     // 5% de patients indigents
        ];
        
        $random = rand(1, 100);
        $cumulative = 0;
        
        foreach ($types as $type => $percentage) {
            $cumulative += $percentage;
            if ($random <= $cumulative) {
                return $type;
            }
        }
        
        return 'standard'; // Par défaut
    }
    
    /**
     * Créer l'historique de création du patient
     */
    private function createHistoriqueCreateEdit(Patient $patient): void
    {
        $personne = $patient->personne;
        
        HistoriqueCreateEdit::create([
            'contenu' => sprintf(
                'nom: %s, prenom: %s, sexe: %s, date_naissance: %s, nip: %s',
                $personne->nom,
                $personne->prenom,
                $personne->sexe,
                $personne->date_naissance,
                $patient->nip
            ),
            'action' => 'CREATION',
            'patient_id' => $patient->id,
            'created_by' => $patient->created_by,
        ]);
    }

    /**
     * Afficher les statistiques de génération
     */
    private function displayStatistics(): void
    {
        $this->command->newLine();
        $this->command->info('📊 Statistiques de génération:');
        
        $totalPatients = Patient::count();
        $patientsUrgence = Patient::where('urgence', true)->count();
        $patientsAvecEmail = Patient::whereNotNull('email')->count();
        $patientsAvecTelephone2 = Patient::whereNotNull('telephone2')->count();
        
        $this->command->line("   • Total patients: {$totalPatients}");
        $this->command->line("   • Patients en urgence: {$patientsUrgence}");
        $this->command->line("   • Patients avec email: {$patientsAvecEmail}");
        $this->command->line("   • Patients avec téléphone 2: {$patientsAvecTelephone2}");
        
        // Statistiques des types de patients
        $typesPatients = TypePatient::selectRaw('type, COUNT(*) as count')
            ->groupBy('type')
            ->orderBy('count', 'desc')
            ->get();
            
        $this->command->line("   • Répartition par type de patient:");
        foreach ($typesPatients as $type) {
            $percentage = round(($type->count / $totalPatients) * 100, 1);
            $this->command->line("     - {$type->type}: {$type->count} ({$percentage}%)");
        }
        
        // Statistiques des assurances
        $totalAssurances = Assurance::count();
        $assurancesActives = Assurance::where('is_active', true)->count();
        $assurancesInactives = Assurance::where('is_active', false)->count();
        $assurancesTauxGlobal = Assurance::where('taux_globale', true)->count();
        $assurancesTauxPrestation = Assurance::where('taux_globale', false)->count();
        $totalAssurancePrestations = AssurancePrestation::count();
        $totalPatientAssurances = PatientAssurance::count();
        
        $this->command->line("   • Données d'assurance:");
        $this->command->line("     - Total assurances: {$totalAssurances}");
        $this->command->line("     - Assurances actives: {$assurancesActives}");
        $this->command->line("     - Assurances inactives: {$assurancesInactives}");
        $this->command->line("     - Assurances à taux global: {$assurancesTauxGlobal}");
        $this->command->line("     - Assurances à taux par prestation: {$assurancesTauxPrestation}");
        $this->command->line("     - Total liaisons patient-assurance: {$totalPatientAssurances}");
        $this->command->line("     - Total taux par prestation: {$totalAssurancePrestations}");
        
        // Statistiques de l'historique
        $totalHistorique = HistoriqueCreateEdit::count();
        $historiqueCreation = HistoriqueCreateEdit::where('action', 'CREATION')->count();
        $historiqueEdition = HistoriqueCreateEdit::where('action', 'EDITION')->count();
        
        $this->command->line("   • Historique des créations/éditions:");
        $this->command->line("     - Total entrées historique: {$totalHistorique}");
        $this->command->line("     - Entrées de création: {$historiqueCreation}");
        $this->command->line("     - Entrées d'édition: {$historiqueEdition}");
        
        // Répartition par religion
        $religions = Patient::selectRaw('religion, COUNT(*) as count')
            ->groupBy('religion')
            ->orderBy('count', 'desc')
            ->get();
            
        $this->command->line("   • Répartition par religion:");
        foreach ($religions as $religion) {
            $percentage = round(($religion->count / $totalPatients) * 100, 1);
            $this->command->line("     - {$religion->religion}: {$religion->count} ({$percentage}%)");
        }
        
        // Répartition par niveau d'études
        $niveaux = Patient::selectRaw('niveau_etudes, COUNT(*) as count')
            ->groupBy('niveau_etudes')
            ->orderBy('count', 'desc')
            ->get();
            
        $this->command->line("   • Répartition par niveau d'études:");
        foreach ($niveaux as $niveau) {
            $percentage = round(($niveau->count / $totalPatients) * 100, 1);
            $this->command->line("     - {$niveau->niveau_etudes}: {$niveau->count} ({$percentage}%)");
        }
    }
} 