<?php

namespace App\Console\Commands;

use Asnec\Referentiels\App\Models\Department;
use Asnec\Users\App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class GenerateDepartmentsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'departments:generate
                            {--departments=30 : Nombre de départements à générer}
                            {--force : Forcer la génération même si des données existent déjà}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Générer des départements de test';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $nbDepartments = (int) $this->option('departments');
        $force = $this->option('force');

        // Vérifier si des données existent déjà
        $existingDepartments = Department::count();

        if ($existingDepartments > 0 && !$force) {
            $this->info("Données existantes trouvées :");
            $this->info("- Départements : {$existingDepartments}");

            if (!$this->confirm("Voulez-vous continuer et ajouter de nouvelles données ?")) {
                $this->info('Génération annulée.');
                return 0;
            }
        }

        $this->info("🚀 Début de la génération des départements...");
        $this->info("🏥 Départements : {$nbDepartments}");

        // Vérifications préalables
        $this->performPreChecks();

        try {
            DB::beginTransaction();

            // Générer les départements
            $this->info("\n🏥 Génération des départements...");
            $departments = $this->generateDepartments($nbDepartments);

            DB::commit();

            // Afficher les statistiques
            $this->displayStatistics();

            $this->info("\n✅ Génération terminée avec succès !");

        } catch (\Exception $e) {
            DB::rollBack();
            $this->error("❌ Erreur lors de la génération : " . $e->getMessage());
            return 1;
        }

        return 0;
    }

    protected function performPreChecks()
    {
        $this->info("🔍 Vérifications préalables...");

        // Vérifier les utilisateurs
        $usersCount = User::count();
        if ($usersCount === 0) {
            $this->error("❌ Aucun utilisateur trouvé. Veuillez d'abord créer des utilisateurs.");
            exit(1);
        }
        $this->info("   ✅ {$usersCount} utilisateurs trouvés");

        // Vérifier la connexion à la base de données
        try {
            DB::connection()->getPdo();
            $this->info("   ✅ Connexion à la base de données OK");
        } catch (\Exception $e) {
            $this->error("❌ Erreur de connexion à la base de données : " . $e->getMessage());
            exit(1);
        }

        $this->info("✅ Toutes les vérifications sont passées !");
    }


    protected function generateDepartments(int $count): array
    {
        $progressBar = $this->output->createProgressBar($count);
        $departments = [];

        // Types de départements
        $types = ['direction', 'service', 'unite', 'entrepot', 'partenairePrescripteur'];
        $parentDepartments = [];

        for ($i = 0; $i < $count; $i++) {
            $factory = Department::factory();

            // 70% de départements principaux, 30% de sous-départements
            if ($i < $count * 0.7 || empty($parentDepartments)) {
                // Département principal
                if ($i < count($types)) {
                    $factory = $factory->{$types[$i]}();
                }

                $department = $factory->create();

                // Ajouter aux parents potentiels si c'est un service ou une direction
                if (in_array($department->type, ['DIRECTION', 'SERVICE'])) {
                    $parentDepartments[] = $department;
                }
            } else {
                // Sous-département
                $parent = $this->faker->randomElement($parentDepartments);
                $department = $factory->enfantDe($parent)->create();
            }

            // 85% actifs, 15% inactifs
            if ($i >= $count * 0.85) {
                $department->update(['status' => false]);
            }

            $departments[] = $department;
            $progressBar->advance();
        }

        $progressBar->finish();
        $this->line("");

        return $departments;
    }

    protected function displayStatistics()
    {
        $this->info("\n📊 Statistiques de génération :");

        // Départements
        $totalDepartments = Department::count();
        $departmentsActifs = Department::where('status', true)->count();
        $departmentsVisiblesAccueil = Department::where('visible_acceuil', true)->count();
        $departmentsParents = Department::whereNull('parent_id')->count();
        $departmentsEnfants = Department::whereNotNull('parent_id')->count();

        $this->line("   • Total départements : {$totalDepartments}");
        $this->line("     - Actifs : {$departmentsActifs} (" . round(($departmentsActifs / $totalDepartments) * 100, 1) . "%)");
        $this->line("     - Visibles accueil : {$departmentsVisiblesAccueil} (" . round(($departmentsVisiblesAccueil / $totalDepartments) * 100, 1) . "%)");
        $this->line("     - Départements principaux : {$departmentsParents}");
        $this->line("     - Sous-départements : {$departmentsEnfants}");

        // Répartition par type
        $typeStats = Department::select('type', DB::raw('count(*) as count'))
            ->groupBy('type')
            ->pluck('count', 'type');

        $this->line("   • Répartition par type :");
        foreach ($typeStats as $type => $count) {
            $percentage = round(($count / $totalDepartments) * 100, 1);
            $this->line("     - {$type} : {$count} ({$percentage}%)");
        }

        // Départements avec coordonnées GPS
        $departmentsAvecGPS = Department::whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->count();
        $this->line("   • Départements avec coordonnées GPS : {$departmentsAvecGPS} (" . round(($departmentsAvecGPS / $totalDepartments) * 100, 1) . "%)");

        // Départements en travaux
        $departmentsEnTravaux = Department::whereNotNull('date_debut_travaux')
            ->whereNotNull('date_fin_travaux')
            ->count();
        if ($departmentsEnTravaux > 0) {
            $this->line("   • Départements en travaux : {$departmentsEnTravaux}");
        }

        // Entrepôts
        $entrepots = Department::where('type', 'ENTREPOT')->count();
        if ($entrepots > 0) {
            $entrepotsCentrales = Department::where('type', 'ENTREPOT')
                ->where('type_entrepot', 'CENTRALE')
                ->count();
            $entrepotsRelais = Department::where('type', 'ENTREPOT')
                ->where('type_entrepot', 'RELAIS')
                ->count();

            $this->line("   • Entrepôts : {$entrepots}");
            $this->line("     - Centrales : {$entrepotsCentrales}");
            $this->line("     - Relais : {$entrepotsRelais}");
        }
    }

    protected $faker;

    public function __construct()
    {
        parent::__construct();
        $this->faker = \Faker\Factory::create();
    }
}