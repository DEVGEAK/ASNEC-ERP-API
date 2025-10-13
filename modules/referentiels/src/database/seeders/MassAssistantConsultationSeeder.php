<?php

namespace Asnec\Referentiels\Database\Seeders;

use Asnec\Referentiels\App\Models\AssistantConsultation;
use Asnec\Referentiels\App\Models\PropositionHypothese;
use Asnec\Referentiels\App\Models\Protocole;
use Asnec\Referentiels\App\Models\SourceProtocole;
use Asnec\Referentiels\App\Models\VersionProtocole;
use Asnec\Referentiels\App\Models\PrescriptionProtocole;
use Asnec\Referentiels\App\Models\ExamenProtocole;
use Asnec\Referentiels\App\Models\SoinProtocole;
use Asnec\Referentiels\App\Models\Pathologie;
use Asnec\Referentiels\App\Models\Symptome;
use Asnec\Referentiels\App\Models\Prestation;
use Asnec\Users\App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Faker\Factory as Faker;

class MassAssistantConsultationSeeder extends Seeder
{
    protected $count = 50;
    protected $batchSize = 10;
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

        // Vérifier qu'il y a des pathologies
        if (\Asnec\Referentiels\App\Models\Pathologie::count() === 0) {
            $this->command->error('Aucune pathologie trouvée. Veuillez d\'abord exécuter MedicalDataSeeder.');
            return;
        }

        // Vérifier qu'il y a des symptômes
        if (\Asnec\Referentiels\App\Models\Symptome::count() === 0) {
            $this->command->error('Aucun symptôme trouvé. Veuillez d\'abord exécuter MedicalDataSeeder.');
            return;
        }

        $this->command->info("Début de la génération de {$this->count} assistant consultations...");
        
        $batchSize = $this->batchSize;
        $totalAssistants = $this->count;
        $progressBar = $this->command->getOutput()->createProgressBar($totalAssistants);
        
        try {
            DB::beginTransaction();
            
            for ($i = 0; $i < $totalAssistants; $i += $batchSize) {
                $currentBatchSize = min($batchSize, $totalAssistants - $i);
                
                // Générer les assistant consultations par lot
                for ($j = 0; $j < $currentBatchSize; $j++) {
                    $this->createAssistantConsultationWithData();
                    $progressBar->advance();
                }
                
                // Log de progression
                if (($i + $batchSize) % 50 === 0) {
                    Log::channel('asnec-health')->info("Progression génération assistant consultations: " . ($i + $batchSize) . "/" . $totalAssistants);
                }
            }
            
            DB::commit();
            $progressBar->finish();
            
            $this->command->newLine();
            $this->command->info("✅ Génération de {$totalAssistants} assistant consultations terminée avec succès !");
            
            // Statistiques finales
            $this->displayStatistics();
            
        } catch (\Exception $e) {
            DB::rollBack();
            $progressBar->finish();
            
            $this->command->newLine();
            $this->command->error('❌ Erreur lors de la génération des assistant consultations: ' . $e->getMessage());
            
            Log::channel('asnec-health')->error('Erreur lors de la génération massive d\'assistant consultations', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
        }
    }
    
    /**
     * Créer une assistant consultation complète avec toutes ses données
     */
    private function createAssistantConsultationWithData(): void
    {
        // 1. Créer l'assistant consultation
        $assistant = AssistantConsultation::create([
            'nom' => $this->generateAssistantName(),
            'description' => $this->faker->optional(0.8)->paragraph(3),
            'actif' => $this->faker->boolean(90), // 90% actifs
            'created_by' => User::inRandomOrder()->first()->id,
        ]);

        // 2. Créer les sources et versions de protocole si elles n'existent pas
        $this->ensureSourcesAndVersions();

        // 3. Créer une pathologie aléatoire
        $pathologie = Pathologie::inRandomOrder()->first();

        // 4. Créer la proposition hypothèse
        $this->createPropositionHypothese($assistant, $pathologie);

        // 5. Créer le protocole
        $this->createProtocole($assistant, $pathologie);
    }
    
    /**
     * Créer une proposition hypothèse avec symptômes
     */
    private function createPropositionHypothese(AssistantConsultation $assistant, Pathologie $pathologie): void
    {
        $proposition = PropositionHypothese::create([
            'nom' => $assistant->nom,
            'pathologie_id' => $pathologie->id,
            'assistant_consultation_id' => $assistant->id,
            'type_presomption' => $this->faker->randomElement(['FAIBLE', 'MOYENNE', 'FORTE', 'CONFIRMEE']),
            'score_seuil' => $this->faker->randomFloat(2, 1.5, 3.5),
            'actif' => true,
        ]);

        // Attacher des symptômes aléatoires (entre 3 et 8 symptômes)
        $symptomes = Symptome::inRandomOrder()->limit(rand(3, 8))->get();
        
        foreach ($symptomes as $index => $symptome) {
            $proposition->symptomes()->attach($symptome->id, [
                'poids' => $this->faker->randomFloat(2, 0.5, 2.0),
                'presence_obligatoire' => $this->faker->boolean(20), // 20% obligatoires
                'ordre_importance' => $index + 1,
                'commentaire' => $this->faker->optional(0.3)->sentence(),
            ]);
        }
    }
    
    /**
     * Créer un protocole avec examens, soins et prescriptions
     */
    private function createProtocole(AssistantConsultation $assistant, Pathologie $pathologie): void
    {
        $protocole = Protocole::create([
            'nom' => $assistant->nom,
            'source_id' => SourceProtocole::inRandomOrder()->first()?->id,
            'pathologie_id' => $pathologie->id,
            'version_protocole_id' => VersionProtocole::inRandomOrder()->first()?->id,
            'assistant_consultation_id' => $assistant->id,
            'actif' => true,
        ]);

        // Créer des examens si des prestations existent
        $prestations = Prestation::inRandomOrder()->limit(rand(2, 5))->get();
        if ($prestations->isNotEmpty()) {
            $this->createExamens($protocole, $prestations);
            $this->createSoins($protocole, $prestations);
            $this->createPrescriptions($protocole, $prestations);
            $this->createMedicamentsAlternatifs($protocole, $prestations);
        }
    }
    
    /**
     * Créer des examens pour le protocole
     */
    private function createExamens(Protocole $protocole, $prestations): void
    {
        $examensCount = rand(1, min(3, $prestations->count()));
        $examensPrestations = $prestations->random($examensCount);
        
        foreach ($examensPrestations as $index => $prestation) {
            ExamenProtocole::create([
                'protocole_id' => $protocole->id,
                'prestation_id' => $prestation->id,
                'renseignements_cliniques' => $this->faker->optional(0.7)->paragraph(2),
                'indication' => $this->faker->optional(0.8)->sentence(),
                'niveau_priorite' => $this->faker->randomElement(['NORMAL', 'URGENT', 'TRES_URGENT']),
                'ordre' => $index + 1,
            ]);
        }
    }
    
    /**
     * Créer des soins pour le protocole
     */
    private function createSoins(Protocole $protocole, $prestations): void
    {
        $soinsCount = rand(1, min(3, $prestations->count()));
        $soinsPrestations = $prestations->random($soinsCount);
        
        foreach ($soinsPrestations as $index => $prestation) {
            SoinProtocole::create([
                'protocole_id' => $protocole->id,
                'prestation_id' => $prestation->id,
                'instruction_specifique' => $this->faker->optional(0.6)->paragraph(2),
                'frequence_par_jour' => $this->faker->optional(0.7)->numberBetween(1, 4),
                'duree_jours' => $this->faker->optional(0.8)->numberBetween(3, 14),
                'niveau_priorite' => $this->faker->randomElement(['NORMAL', 'URGENT', 'TRES_URGENT']),
                'ordre' => $index + 1,
            ]);
        }
    }
    
    /**
     * Créer des prescriptions pour le protocole
     */
    private function createPrescriptions(Protocole $protocole, $prestations): void
    {
        $prescriptionsCount = rand(1, min(4, $prestations->count()));
        $prescriptionsPrestations = $prestations->random($prescriptionsCount);
        
        foreach ($prescriptionsPrestations as $prestation) {
            PrescriptionProtocole::create([
                'protocole_id' => $protocole->id,
                'prestation_id' => $prestation->id,
                'posologie' => $this->faker->optional(0.8)->sentence(),
                'duree_jours' => $this->faker->optional(0.7)->numberBetween(5, 21),
                'voie_administration' => $this->faker->randomElement(['ORALE', 'IV', 'IM', 'SC', 'TOPICALE']),
                'condition_prescription' => $this->faker->optional(0.5)->sentence(),
            ]);
        }
    }
    
    /**
     * Créer des médicaments alternatifs pour le protocole
     */
    private function createMedicamentsAlternatifs(Protocole $protocole, $prestations): void
    {
        $alternatifsCount = rand(0, min(2, $prestations->count()));
        if ($alternatifsCount > 0) {
            $alternatifsPrestations = $prestations->random($alternatifsCount);
            $protocole->medicamentsAlternatifs()->attach($alternatifsPrestations->pluck('id')->toArray());
        }
    }
    
    /**
     * S'assurer que les sources et versions de protocole existent
     */
    private function ensureSourcesAndVersions(): void
    {
        // Créer des sources de protocole si elles n'existent pas
        if (SourceProtocole::count() === 0) {
            $sources = [
                ['nom' => 'OMS', 'code' => 'OMS', 'description' => 'Organisation Mondiale de la Santé'],
                ['nom' => 'HAS', 'code' => 'HAS', 'description' => 'Haute Autorité de Santé'],
                ['nom' => 'CNAM', 'code' => 'CNAM', 'description' => 'Caisse Nationale d\'Assurance Maladie'],
                ['nom' => 'CNPS', 'code' => 'CNPS', 'description' => 'Caisse Nationale de Prévoyance Sociale'],
            ];
            
            foreach ($sources as $source) {
                SourceProtocole::create($source);
            }
        }
        
        // Créer des versions de protocole si elles n'existent pas
        if (VersionProtocole::count() === 0) {
            $versions = [
                ['nom' => 'Version 1.0', 'code' => 'V1.0'],
                ['nom' => 'Version 2.0', 'code' => 'V2.0'],
                ['nom' => 'Version 3.0', 'code' => 'V3.0'],
                ['nom' => 'Version Beta', 'code' => 'BETA'],
            ];
            
            foreach ($versions as $version) {
                VersionProtocole::create($version);
            }
        }
    }
    
    /**
     * Générer un nom d'assistant consultation réaliste
     */
    private function generateAssistantName(): string
    {
        $prefixes = [
            'Assistant', 'Guide', 'Aide', 'Support', 'Conseil', 'Orientation'
        ];
        
        $suffixes = [
            'Diagnostic', 'Consultation', 'Urgence', 'Chirurgie', 'Cardiologie',
            'Neurologie', 'Pneumologie', 'Gastro-entérologie', 'Dermatologie',
            'Ophtalmologie', 'ORL', 'Gynécologie', 'Pédiatrie', 'Gériatrie'
        ];
        
        $prefix = $this->faker->randomElement($prefixes);
        $suffix = $this->faker->randomElement($suffixes);
        
        return "{$prefix} {$suffix}";
    }

    /**
     * Afficher les statistiques de génération
     */
    private function displayStatistics(): void
    {
        $this->command->newLine();
        $this->command->info('📊 Statistiques de génération:');
        
        $totalAssistants = AssistantConsultation::count();
        $assistantsActifs = AssistantConsultation::where('actif', true)->count();
        $totalPropositions = PropositionHypothese::count();
        $totalProtocoles = Protocole::count();
        $totalExamens = ExamenProtocole::count();
        $totalSoins = SoinProtocole::count();
        $totalPrescriptions = PrescriptionProtocole::count();
        
        $this->command->line("   • Total assistant consultations: {$totalAssistants}");
        $this->command->line("   • Assistant consultations actifs: {$assistantsActifs}");
        $this->command->line("   • Total propositions hypothèses: {$totalPropositions}");
        $this->command->line("   • Total protocoles: {$totalProtocoles}");
        $this->command->line("   • Total examens: {$totalExamens}");
        $this->command->line("   • Total soins: {$totalSoins}");
        $this->command->line("   • Total prescriptions: {$totalPrescriptions}");
        
        // Statistiques des types de présomption
        $typesPresomption = PropositionHypothese::selectRaw('type_presomption, COUNT(*) as count')
            ->groupBy('type_presomption')
            ->orderBy('count', 'desc')
            ->get();
            
        $this->command->line("   • Répartition par type de présomption:");
        foreach ($typesPresomption as $type) {
            $percentage = round(($type->count / $totalPropositions) * 100, 1);
            $this->command->line("     - {$type->type_presomption}: {$type->count} ({$percentage}%)");
        }
        
        // Statistiques des niveaux de priorité
        $prioritesExamens = ExamenProtocole::selectRaw('niveau_priorite, COUNT(*) as count')
            ->groupBy('niveau_priorite')
            ->orderBy('count', 'desc')
            ->get();
            
        $this->command->line("   • Répartition par niveau de priorité (examens):");
        foreach ($prioritesExamens as $priorite) {
            $percentage = round(($priorite->count / $totalExamens) * 100, 1);
            $this->command->line("     - {$priorite->niveau_priorite}: {$priorite->count} ({$percentage}%)");
        }
        
        // Statistiques des voies d'administration
        $voiesAdmin = PrescriptionProtocole::selectRaw('voie_administration, COUNT(*) as count')
            ->groupBy('voie_administration')
            ->orderBy('count', 'desc')
            ->get();
            
        $this->command->line("   • Répartition par voie d'administration:");
        foreach ($voiesAdmin as $voie) {
            $percentage = round(($voie->count / $totalPrescriptions) * 100, 1);
            $this->command->line("     - {$voie->voie_administration}: {$voie->count} ({$percentage}%)");
        }
    }
}
