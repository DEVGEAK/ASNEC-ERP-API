<?php

namespace Asnec\Referentiels\Database\Seeders;

use Asnec\Referentiels\App\Models\PropositionHypothese;
use Asnec\Referentiels\App\Models\Pathologie;
use Asnec\Referentiels\App\Models\Symptome;
use Asnec\Referentiels\App\Models\CategorieSymptome;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class MassPropositionHypotheseSeeder extends Seeder
{
    protected $propositionsPerPathology = 1; // 1 proposition par pathologie par défaut
    protected $symptomesPerPropositionMin = 3;
    protected $symptomesPerPropositionMax = 8;
    protected $batchSize = 50;
    protected $command;

    /**
     * Définir la commande pour afficher les informations
     */
    public function setCommand($command): void
    {
        $this->command = $command;
    }

    /**
     * Définir le nombre de propositions par pathologie
     */
    public function setPropositionsPerPathology($count): void
    {
        $this->propositionsPerPathology = $count;
    }

    /**
     * Définir la plage de symptômes par proposition
     */
    public function setSymptomesRange($min, $max): void
    {
        $this->symptomesPerPropositionMin = $min;
        $this->symptomesPerPropositionMax = $max;
    }

    /**
     * Définir la taille des lots
     */
    public function setBatchSize($batchSize): void
    {
        $this->batchSize = $batchSize;
    }

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->command->info("🚀 Début de la génération des propositions d'hypothèses...");

        // Vérifications préalables
        $this->performPreChecks();

        try {
            DB::beginTransaction();

            // Récupérer toutes les pathologies
            $pathologies = Pathologie::with('categoriePathologie')->get();

            if ($pathologies->isEmpty()) {
                $this->command->error('❌ Aucune pathologie trouvée. Veuillez d\'abord exécuter medical:generate.');
                return;
            }

            $this->command->info("\n📋 Génération des propositions d'hypothèses pour {$pathologies->count()} pathologies...");
            $progressBar = $this->command->getOutput()->createProgressBar($pathologies->count());

            foreach ($pathologies as $pathologie) {
                $this->createPropositionsForPathology($pathologie);
                $progressBar->advance();
            }

            $progressBar->finish();

            DB::commit();

            $this->command->newLine();
            $this->command->info('✅ Génération terminée avec succès !');

            // Afficher les statistiques
            $this->displayStatistics();

        } catch (\Exception $e) {
            DB::rollBack();

            $this->command->newLine();
            $this->command->error('❌ Erreur lors de la génération: ' . $e->getMessage());

            Log::channel('asnec-health')->error('Erreur lors de la génération des propositions d\'hypothèses', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            throw $e;
        }
    }

    /**
     * Effectuer les vérifications préalables
     */
    private function performPreChecks(): void
    {
        $this->command->info('🔍 Vérifications préalables...');

        // Vérifier les pathologies
        $pathologiesCount = Pathologie::count();
        if ($pathologiesCount === 0) {
            $this->command->error('❌ Aucune pathologie trouvée. Veuillez d\'abord exécuter medical:generate.');
            exit(1);
        }
        $this->command->info("   ✅ {$pathologiesCount} pathologies trouvées");

        // Vérifier les symptômes
        $symptomesCount = Symptome::count();
        if ($symptomesCount === 0) {
            $this->command->error('❌ Aucun symptôme trouvé. Veuillez d\'abord exécuter medical:generate.');
            exit(1);
        }
        $this->command->info("   ✅ {$symptomesCount} symptômes trouvés");

        // Vérifier la connexion à la base de données
        try {
            DB::connection()->getPdo();
            $this->command->info('   ✅ Connexion à la base de données OK');
        } catch (\Exception $e) {
            $this->command->error('❌ Erreur de connexion à la base de données: ' . $e->getMessage());
            exit(1);
        }

        $this->command->info('✅ Toutes les vérifications sont passées !');
        $this->command->newLine();
    }

    /**
     * Créer les propositions d'hypothèses pour une pathologie
     */
    private function createPropositionsForPathology(Pathologie $pathologie): void
    {
        for ($i = 0; $i < $this->propositionsPerPathology; $i++) {
            // Déterminer le type de présomption selon la gravité de la pathologie
            $typePresomption = $this->getTypePresomption($pathologie);

            // Calculer le score seuil
            $scoreSeuil = $this->getScoreSeuil($typePresomption);

            // Créer la proposition d'hypothèse
            $proposition = PropositionHypothese::create([
                'nom' => $this->generatePropositionName($pathologie, $i),
                'pathologie_id' => $pathologie->id,
                'type_presomption' => $typePresomption,
                'score_seuil' => $scoreSeuil,
                'actif' => true,
            ]);

            // Associer des symptômes à cette proposition
            $this->attachSymptomesToProposition($proposition, $pathologie);
        }
    }

    /**
     * Générer un nom pour la proposition
     */
    private function generatePropositionName(Pathologie $pathologie, int $index): string
    {
        if ($this->propositionsPerPathology === 1) {
            return "Diagnostic de {$pathologie->name}";
        }

        $variants = ['Forme typique', 'Forme atypique', 'Forme grave', 'Forme légère', 'Forme modérée'];
        return $variants[$index % count($variants)] . " de {$pathologie->name}";
    }

    /**
     * Déterminer le type de présomption selon la pathologie
     */
    private function getTypePresomption(Pathologie $pathologie): string
    {
        // Les pathologies graves nécessitent une forte présomption
        if ($pathologie->gravite) {
            $types = ['FORTE' => 60, 'CONFIRMEE' => 30, 'MOYENNE' => 10];
        } else {
            $types = ['MOYENNE' => 50, 'FAIBLE' => 30, 'FORTE' => 20];
        }

        $random = rand(1, 100);
        $cumulative = 0;

        foreach ($types as $type => $percentage) {
            $cumulative += $percentage;
            if ($random <= $cumulative) {
                return $type;
            }
        }

        return 'MOYENNE';
    }

    /**
     * Calculer le score seuil selon le type de présomption
     */
    private function getScoreSeuil(string $typePresomption): float
    {
        return match ($typePresomption) {
            'FAIBLE' => round(rand(100, 150) / 100, 2),      // 1.00 - 1.50
            'MOYENNE' => round(rand(200, 300) / 100, 2),     // 2.00 - 3.00
            'FORTE' => round(rand(400, 600) / 100, 2),       // 4.00 - 6.00
            'CONFIRMEE' => round(rand(700, 1000) / 100, 2),  // 7.00 - 10.00
            default => 2.00,
        };
    }

    /**
     * Attacher des symptômes à une proposition d'hypothèse
     */
    private function attachSymptomesToProposition(PropositionHypothese $proposition, Pathologie $pathologie): void
    {
        // Récupérer les symptômes de la même catégorie que la pathologie (logique médicale)
        $symptomes = $this->getRelevantSymptomes($pathologie);

        if ($symptomes->isEmpty()) {
            // Si aucun symptôme pertinent, prendre des symptômes aléatoires
            $symptomes = Symptome::inRandomOrder()
                ->limit(rand($this->symptomesPerPropositionMin, $this->symptomesPerPropositionMax))
                ->get();
        }

        // Nombre de symptômes à associer
        $nombreSymptomes = min(
            rand($this->symptomesPerPropositionMin, $this->symptomesPerPropositionMax),
            $symptomes->count()
        );

        $symptomesToAttach = $symptomes->random(min($nombreSymptomes, $symptomes->count()));

        $attachData = [];
        $ordreImportance = 1;

        foreach ($symptomesToAttach as $symptome) {
            // Déterminer si le symptôme est obligatoire (20% de chance)
            $presenceObligatoire = rand(1, 100) <= 20;

            // Poids du symptôme (plus élevé pour les symptômes obligatoires)
            $poids = $presenceObligatoire
                ? round(rand(200, 300) / 100, 2)  // 2.00 - 3.00
                : round(rand(50, 150) / 100, 2);  // 0.50 - 1.50

            $attachData[$symptome->id] = [
                'poids' => $poids,
                'presence_obligatoire' => $presenceObligatoire,
                'ordre_importance' => $ordreImportance++,
                'commentaire' => $this->generateCommentaire($symptome, $presenceObligatoire),
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        // Attacher les symptômes à la proposition
        $proposition->symptomes()->attach($attachData);
    }

    /**
     * Récupérer les symptômes pertinents pour une pathologie
     */
    private function getRelevantSymptomes(Pathologie $pathologie): \Illuminate\Database\Eloquent\Collection
    {
        // Mapper les catégories de pathologies aux catégories de symptômes
        $categoryMapping = [
            'PATH_CARD' => 'SYM_CARD',      // Cardiovasculaire
            'PATH_RESP' => 'SYM_RESP',      // Respiratoire
            'PATH_DIGEST' => 'SYM_DIGEST',  // Digestif
            'PATH_NEURO' => 'SYM_NEURO',    // Neurologique
            'PATH_DERM' => 'SYM_DERM',      // Dermatologique
            'PATH_URO' => 'SYM_URO',        // Urologique
            'PATH_GYNE' => 'SYM_GYNE',      // Gynécologique
            'PATH_ORL' => 'SYM_ORL',        // ORL
            'PATH_MUSC' => 'SYM_MUSC',      // Musculo-squelettique
        ];

        $categoriePathologie = $pathologie->categoriePathologie;

        if (!$categoriePathologie || !isset($categoryMapping[$categoriePathologie->code])) {
            // Si pas de correspondance, inclure aussi les symptômes généraux
            $categorieSymptome = CategorieSymptome::where('code', 'SYM_GEN')->first();
            if ($categorieSymptome) {
                return Symptome::where('categorie_symptome_id', $categorieSymptome->id)
                    ->inRandomOrder()
                    ->limit($this->symptomesPerPropositionMax)
                    ->get();
            }
            return collect();
        }

        // Récupérer les symptômes de la catégorie correspondante + symptômes généraux
        $codeSymptome = $categoryMapping[$categoriePathologie->code];
        $categoriesSymptomes = CategorieSymptome::whereIn('code', [$codeSymptome, 'SYM_GEN'])->pluck('id');

        return Symptome::whereIn('categorie_symptome_id', $categoriesSymptomes)
            ->inRandomOrder()
            ->limit($this->symptomesPerPropositionMax * 2)
            ->get();
    }

    /**
     * Générer un commentaire pour un symptôme
     */
    private function generateCommentaire(Symptome $symptome, bool $obligatoire): ?string
    {
        if ($obligatoire) {
            $commentaires = [
                "Présence indispensable pour le diagnostic de {$symptome->name}",
                "Symptôme cardinal - obligatoire",
                "Critère majeur de diagnostic",
                "Signe pathognomonique",
            ];
        } else {
            $commentaires = [
                "Symptôme fréquemment associé",
                "Peut être présent mais non systématique",
                "Signe d'accompagnement possible",
                "Symptôme secondaire",
                null, // 20% de chance de ne pas avoir de commentaire
            ];
        }

        return $commentaires[array_rand($commentaires)];
    }

    /**
     * Afficher les statistiques de génération
     */
    private function displayStatistics(): void
    {
        $this->command->newLine();
        $this->command->info('📊 Statistiques de génération:');

        $totalPropositions = PropositionHypothese::count();
        $propositionsActives = PropositionHypothese::where('actif', true)->count();

        $this->command->line("   • Total propositions d'hypothèses: {$totalPropositions}");
        $this->command->line("   • Propositions actives: {$propositionsActives}");

        // Statistiques par type de présomption
        $typesPresomption = PropositionHypothese::selectRaw('type_presomption, COUNT(*) as count')
            ->groupBy('type_presomption')
            ->orderBy('count', 'desc')
            ->get();

        $this->command->line("   • Répartition par type de présomption:");
        foreach ($typesPresomption as $type) {
            $percentage = round(($type->count / $totalPropositions) * 100, 1);
            $this->command->line("     - {$type->type_presomption}: {$type->count} ({$percentage}%)");
        }

        // Statistiques des associations symptômes
        $totalAssociations = DB::table('proposition_hypothese_symptome')->count();
        $symptomesObligatoires = DB::table('proposition_hypothese_symptome')
            ->where('presence_obligatoire', true)
            ->count();

        $this->command->line("   • Associations symptômes:");
        $this->command->line("     - Total associations: {$totalAssociations}");
        $this->command->line("     - Symptômes obligatoires: {$symptomesObligatoires}");

        if ($totalPropositions > 0) {
            $moyenneSymptomes = round($totalAssociations / $totalPropositions, 1);
            $this->command->line("     - Moyenne symptômes/proposition: {$moyenneSymptomes}");
        }

        // Score moyen par type de présomption
        $this->command->line("   • Scores seuils moyens par type:");
        foreach ($typesPresomption as $type) {
            $scoreMoyen = PropositionHypothese::where('type_presomption', $type->type_presomption)
                ->avg('score_seuil');
            $scoreMoyen = round($scoreMoyen, 2);
            $this->command->line("     - {$type->type_presomption}: {$scoreMoyen}");
        }
    }
}
