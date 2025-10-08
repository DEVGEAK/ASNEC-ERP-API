<?php

namespace Asnec\Referentiels\Database\Seeders;

use Asnec\Referentiels\App\Models\CategorieSymptome;
use Asnec\Referentiels\App\Models\Symptome;
use Asnec\Referentiels\App\Models\CategoriePlainte;
use Asnec\Referentiels\App\Models\Plainte;
use Asnec\Referentiels\App\Models\CategoriePathologie;
use Asnec\Referentiels\App\Models\Pathologie;
use Asnec\Referentiels\App\Models\Department;
use Asnec\Users\App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class MassMedicalDataSeeder extends Seeder
{
    protected $categoriesSymptomesCount = 10;
    protected $symptomesPerCategoryMin = 5;
    protected $symptomesPerCategoryMax = 15;

    protected $categoriesPlaintesCount = 10;
    protected $plaintesPerCategoryMin = 5;
    protected $plaintesPerCategoryMax = 15;

    protected $categoriesPathologiesCount = 15;
    protected $pathologiesPerCategoryMin = 3;
    protected $pathologiesPerCategoryMax = 10;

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
     * Définir les compteurs personnalisés
     */
    public function setCounts($categoriesSymptomes = null, $categoriesPlaintes = null, $categoriesPathologies = null): void
    {
        if ($categoriesSymptomes !== null) {
            $this->categoriesSymptomesCount = $categoriesSymptomes;
        }
        if ($categoriesPlaintes !== null) {
            $this->categoriesPlaintesCount = $categoriesPlaintes;
        }
        if ($categoriesPathologies !== null) {
            $this->categoriesPathologiesCount = $categoriesPathologies;
        }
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
        $this->command->info("🚀 Début de la génération des données médicales...");

        // Vérifications préalables
        $this->performPreChecks();

        try {
            DB::beginTransaction();

            // 1. Générer les catégories de symptômes et les symptômes
            $this->command->info("\n📋 Génération des catégories de symptômes et symptômes...");
            $this->generateCategoriesSymptomesAndSymptomes();

            // 2. Générer les catégories de plaintes et les plaintes
            $this->command->info("\n📋 Génération des catégories de plaintes et plaintes...");
            $this->generateCategoriesPlaintesAndPlaintes();

            // 3. Générer les catégories de pathologies et les pathologies
            $this->command->info("\n📋 Génération des catégories de pathologies et pathologies...");
            $this->generateCategoriesPathologiesAndPathologies();

            DB::commit();

            $this->command->newLine();
            $this->command->info('✅ Génération terminée avec succès !');

            // Afficher les statistiques
            $this->displayStatistics();

        } catch (\Exception $e) {
            DB::rollBack();

            $this->command->newLine();
            $this->command->error('❌ Erreur lors de la génération: ' . $e->getMessage());

            Log::channel('asnec-health')->error('Erreur lors de la génération des données médicales', [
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

        // Vérifier les utilisateurs
        $usersCount = User::count();
        if ($usersCount === 0) {
            $this->command->error('❌ Aucun utilisateur trouvé. Veuillez d\'abord créer des utilisateurs.');
            exit(1);
        }
        $this->command->info("   ✅ {$usersCount} utilisateurs trouvés");

        // Vérifier les départements
        $departmentsCount = Department::count();
        if ($departmentsCount === 0) {
            $this->command->warn('⚠️  Aucun département trouvé. Les associations avec les départements seront ignorées.');
        } else {
            $this->command->info("   ✅ {$departmentsCount} départements trouvés");
        }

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
     * Générer les catégories de symptômes et les symptômes
     */
    private function generateCategoriesSymptomesAndSymptomes(): void
    {
        $categoriesSymptomesData = [
            ['code' => 'SYM_GEN', 'libelle' => 'Symptômes Généraux'],
            ['code' => 'SYM_RESP', 'libelle' => 'Symptômes Respiratoires'],
            ['code' => 'SYM_CARD', 'libelle' => 'Symptômes Cardiovasculaires'],
            ['code' => 'SYM_DIGEST', 'libelle' => 'Symptômes Digestifs'],
            ['code' => 'SYM_NEURO', 'libelle' => 'Symptômes Neurologiques'],
            ['code' => 'SYM_MUSC', 'libelle' => 'Symptômes Musculo-squelettiques'],
            ['code' => 'SYM_DERM', 'libelle' => 'Symptômes Dermatologiques'],
            ['code' => 'SYM_URO', 'libelle' => 'Symptômes Urologiques'],
            ['code' => 'SYM_GYNE', 'libelle' => 'Symptômes Gynécologiques'],
            ['code' => 'SYM_ORL', 'libelle' => 'Symptômes ORL'],
        ];

        $symptomesParCategorie = [
            'SYM_GEN' => ['Fièvre', 'Fatigue', 'Frissons', 'Sueurs nocturnes', 'Perte de poids', 'Perte d\'appétit', 'Malaise général', 'Asthénie'],
            'SYM_RESP' => ['Toux sèche', 'Toux grasse', 'Dyspnée', 'Expectorations', 'Douleur thoracique respiratoire', 'Sifflement respiratoire', 'Hémoptysie', 'Cyanose', 'Orthopnée'],
            'SYM_CARD' => ['Palpitations', 'Douleur thoracique cardiaque', 'Œdème des membres inférieurs', 'Syncope', 'Vertiges cardiaques', 'Hypertension', 'Hypotension'],
            'SYM_DIGEST' => ['Nausées', 'Vomissements', 'Diarrhée', 'Constipation', 'Douleur abdominale', 'Ballonnements', 'Brûlures d\'estomac', 'Hématémèse', 'Méléna', 'Dysphagie'],
            'SYM_NEURO' => ['Céphalées', 'Vertiges neurologiques', 'Convulsions', 'Parésie', 'Paralysie', 'Troubles de la conscience', 'Confusion', 'Tremblements', 'Paresthésies'],
            'SYM_MUSC' => ['Douleur musculaire', 'Douleur articulaire', 'Raideur', 'Gonflement articulaire', 'Limitation des mouvements', 'Crampes'],
            'SYM_DERM' => ['Éruption cutanée', 'Prurit', 'Rougeur', 'Œdème cutané', 'Ulcération', 'Desquamation', 'Nodules', 'Pétéchies'],
            'SYM_URO' => ['Dysurie', 'Polyurie', 'Oligurie', 'Hématurie', 'Pollakiurie', 'Incontinence urinaire', 'Rétention urinaire'],
            'SYM_GYNE' => ['Métrorragies', 'Ménorragies', 'Aménorrhée', 'Dysménorrhée', 'Leucorrhées', 'Dyspareunie'],
            'SYM_ORL' => ['Otalgie', 'Otorrhée', 'Rhinorrhée', 'Obstruction nasale', 'Épistaxis', 'Odynophagie', 'Dysphonie', 'Acouphènes'],
        ];

        $progressBar = $this->command->getOutput()->createProgressBar($this->categoriesSymptomesCount);

        $createdBy = User::inRandomOrder()->first()->id;
        $departments = Department::all();

        foreach ($categoriesSymptomesData as $index => $categorieData) {
            if ($index >= $this->categoriesSymptomesCount) break;

            // Créer la catégorie
            $categorie = CategorieSymptome::create([
                'code' => $categorieData['code'],
                'libelle' => $categorieData['libelle'],
                'status' => true,
            ]);

            // Créer les symptômes pour cette catégorie
            $symptomes = $symptomesParCategorie[$categorieData['code']] ?? [];
            $symptomsToCreate = [];

            foreach ($symptomes as $symptomeName) {
                $symptomsToCreate[] = [
                    'name' => $symptomeName,
                    'slug' => Str::slug($symptomeName),
                    'description' => 'Symptôme: ' . $symptomeName,
                    'status' => true,
                    'categorie_symptome_id' => $categorie->id,
                    'created_by' => $createdBy,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            // Insérer les symptômes par lot
            if (!empty($symptomsToCreate)) {
                foreach (array_chunk($symptomsToCreate, $this->batchSize) as $chunk) {
                    DB::table('symptomes')->insert($chunk);
                }

                // Associer les symptômes aux départements
                if ($departments->count() > 0) {
                    $createdSymptomes = Symptome::where('categorie_symptome_id', $categorie->id)->get();
                    foreach ($createdSymptomes as $symptome) {
                        $randomDepartments = $departments->random(min(3, $departments->count()));
                        foreach ($randomDepartments as $department) {
                            DB::table('symptome_department')->insert([
                                'symptome_id' => $symptome->id,
                                'department_id' => $department->id,
                                'is_active' => true,
                                'created_at' => now(),
                                'updated_at' => now(),
                            ]);
                        }
                    }
                }
            }

            $progressBar->advance();
        }

        $progressBar->finish();
        $this->command->newLine();
    }

    /**
     * Générer les catégories de plaintes et les plaintes
     */
    private function generateCategoriesPlaintesAndPlaintes(): void
    {
        $categoriesPlaintesData = [
            ['code' => 'PLT_GEN', 'libelle' => 'Plaintes Générales'],
            ['code' => 'PLT_DOUL', 'libelle' => 'Plaintes Douloureuses'],
            ['code' => 'PLT_RESP', 'libelle' => 'Plaintes Respiratoires'],
            ['code' => 'PLT_DIGEST', 'libelle' => 'Plaintes Digestives'],
            ['code' => 'PLT_NEURO', 'libelle' => 'Plaintes Neurologiques'],
            ['code' => 'PLT_PSYCH', 'libelle' => 'Plaintes Psychologiques'],
            ['code' => 'PLT_DERM', 'libelle' => 'Plaintes Dermatologiques'],
            ['code' => 'PLT_URO', 'libelle' => 'Plaintes Urologiques'],
            ['code' => 'PLT_GYNE', 'libelle' => 'Plaintes Gynécologiques'],
            ['code' => 'PLT_TRAUMA', 'libelle' => 'Plaintes Traumatiques'],
        ];

        $plaintesParCategorie = [
            'PLT_GEN' => ['Faiblesse généralisée', 'Sensation de malaise', 'Perte d\'énergie', 'Insomnie', 'Somnolence excessive'],
            'PLT_DOUL' => ['Douleur intense', 'Douleur chronique', 'Douleur aiguë', 'Douleur irradiante', 'Douleur lancinante'],
            'PLT_RESP' => ['Difficulté à respirer', 'Essoufflement', 'Sensation d\'étouffement', 'Respiration sifflante'],
            'PLT_DIGEST' => ['Maux d\'estomac', 'Douleurs abdominales', 'Indigestion', 'Reflux gastrique', 'Ballonnements importants'],
            'PLT_NEURO' => ['Maux de tête sévères', 'Étourdissements', 'Perte d\'équilibre', 'Engourdissement', 'Fourmillements'],
            'PLT_PSYCH' => ['Anxiété', 'Stress', 'Dépression', 'Troubles du sommeil', 'Irritabilité', 'Agitation'],
            'PLT_DERM' => ['Démangeaisons intenses', 'Brûlures cutanées', 'Éruptions douloureuses', 'Plaies qui ne guérissent pas'],
            'PLT_URO' => ['Douleur à la miction', 'Urgence urinaire', 'Difficultés à uriner', 'Fuites urinaires'],
            'PLT_GYNE' => ['Douleurs pelviennes', 'Saignements anormaux', 'Douleurs menstruelles', 'Pertes vaginales anormales'],
            'PLT_TRAUMA' => ['Douleur post-traumatique', 'Gonflement après choc', 'Limitation de mouvement', 'Ecchymoses'],
        ];

        $progressBar = $this->command->getOutput()->createProgressBar($this->categoriesPlaintesCount);

        $createdBy = User::inRandomOrder()->first()->id;
        $departments = Department::all();

        foreach ($categoriesPlaintesData as $index => $categorieData) {
            if ($index >= $this->categoriesPlaintesCount) break;

            // Créer la catégorie
            $categorie = CategoriePlainte::create([
                'code' => $categorieData['code'],
                'libelle' => $categorieData['libelle'],
                'status' => true,
            ]);

            // Créer les plaintes pour cette catégorie
            $plaintes = $plaintesParCategorie[$categorieData['code']] ?? [];
            $plaintesToCreate = [];

            foreach ($plaintes as $plainteName) {
                $plaintesToCreate[] = [
                    'name' => $plainteName,
                    'slug' => Str::slug($plainteName),
                    'description' => 'Plainte: ' . $plainteName,
                    'status' => true,
                    'categorie_plainte_id' => $categorie->id,
                    'created_by' => $createdBy,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            // Insérer les plaintes par lot
            if (!empty($plaintesToCreate)) {
                foreach (array_chunk($plaintesToCreate, $this->batchSize) as $chunk) {
                    DB::table('plaintes')->insert($chunk);
                }

                // Associer les plaintes aux départements
                if ($departments->count() > 0) {
                    $createdPlaintes = Plainte::where('categorie_plainte_id', $categorie->id)->get();
                    foreach ($createdPlaintes as $plainte) {
                        $randomDepartments = $departments->random(min(3, $departments->count()));
                        foreach ($randomDepartments as $department) {
                            DB::table('plainte_department')->insert([
                                'plainte_id' => $plainte->id,
                                'department_id' => $department->id,
                                'is_active' => true,
                                'created_at' => now(),
                                'updated_at' => now(),
                            ]);
                        }
                    }
                }
            }

            $progressBar->advance();
        }

        $progressBar->finish();
        $this->command->newLine();
    }

    /**
     * Générer les catégories de pathologies et les pathologies
     */
    private function generateCategoriesPathologiesAndPathologies(): void
    {
        $categoriesPathologiesData = [
            ['code' => 'PATH_INFECT', 'libelle' => 'Maladies Infectieuses'],
            ['code' => 'PATH_CARD', 'libelle' => 'Maladies Cardiovasculaires'],
            ['code' => 'PATH_RESP', 'libelle' => 'Maladies Respiratoires'],
            ['code' => 'PATH_DIGEST', 'libelle' => 'Maladies Digestives'],
            ['code' => 'PATH_ENDO', 'libelle' => 'Maladies Endocriniennes'],
            ['code' => 'PATH_NEURO', 'libelle' => 'Maladies Neurologiques'],
            ['code' => 'PATH_HEMAT', 'libelle' => 'Maladies Hématologiques'],
            ['code' => 'PATH_RHUM', 'libelle' => 'Maladies Rhumatologiques'],
            ['code' => 'PATH_DERM', 'libelle' => 'Maladies Dermatologiques'],
            ['code' => 'PATH_URO', 'libelle' => 'Maladies Urologiques'],
            ['code' => 'PATH_GYNE', 'libelle' => 'Maladies Gynécologiques'],
            ['code' => 'PATH_OPHT', 'libelle' => 'Maladies Ophtalmologiques'],
            ['code' => 'PATH_ORL', 'libelle' => 'Maladies ORL'],
            ['code' => 'PATH_PSYCH', 'libelle' => 'Maladies Psychiatriques'],
            ['code' => 'PATH_CANCER', 'libelle' => 'Cancers'],
        ];

        $pathologiesParCategorie = [
            'PATH_INFECT' => ['Paludisme', 'Tuberculose', 'VIH/SIDA', 'Méningite', 'Pneumonie infectieuse', 'Hépatite virale', 'Typhoïde', 'Choléra'],
            'PATH_CARD' => ['Hypertension artérielle', 'Insuffisance cardiaque', 'Infarctus du myocarde', 'Arythmie cardiaque', 'Angine de poitrine'],
            'PATH_RESP' => ['Asthme', 'Bronchite chronique', 'Emphysème', 'BPCO', 'Pneumothorax'],
            'PATH_DIGEST' => ['Ulcère gastrique', 'Gastrite', 'Cirrhose', 'Pancréatite', 'Appendicite', 'Occlusion intestinale'],
            'PATH_ENDO' => ['Diabète type 1', 'Diabète type 2', 'Hypothyroïdie', 'Hyperthyroïdie', 'Syndrome métabolique'],
            'PATH_NEURO' => ['AVC', 'Épilepsie', 'Migraine', 'Maladie de Parkinson', 'Sclérose en plaques', 'Neuropathie'],
            'PATH_HEMAT' => ['Anémie', 'Leucémie myéloïde', 'Drépanocytose', 'Hémophilie', 'Thrombose'],
            'PATH_RHUM' => ['Arthrose', 'Polyarthrite rhumatoïde', 'Goutte', 'Lupus', 'Fibromyalgie'],
            'PATH_DERM' => ['Eczéma', 'Psoriasis', 'Urticaire', 'Mycose cutanée', 'Zona'],
            'PATH_URO' => ['Infection urinaire', 'Insuffisance rénale', 'Lithiase urinaire', 'Prostatite'],
            'PATH_GYNE' => ['Endométriose', 'Fibrome utérin', 'Kystes ovariens', 'Candidose vaginale'],
            'PATH_OPHT' => ['Cataracte', 'Glaucome', 'Conjonctivite', 'Rétinopathie diabétique'],
            'PATH_ORL' => ['Otite', 'Sinusite', 'Pharyngite', 'Laryngite', 'Amygdalite'],
            'PATH_PSYCH' => ['Dépression', 'Troubles anxieux', 'Troubles bipolaires', 'Schizophrénie'],
            'PATH_CANCER' => ['Cancer du sein', 'Cancer du poumon', 'Cancer colorectal', 'Cancer de la prostate', 'Leucémie lymphoïde'],
        ];

        $progressBar = $this->command->getOutput()->createProgressBar($this->categoriesPathologiesCount);

        $createdBy = User::inRandomOrder()->first()->id;
        $departments = Department::all();

        foreach ($categoriesPathologiesData as $index => $categorieData) {
            if ($index >= $this->categoriesPathologiesCount) break;

            // Créer la catégorie
            $categorie = CategoriePathologie::create([
                'code' => $categorieData['code'],
                'libelle' => $categorieData['libelle'],
                'status' => true,
            ]);

            // Créer les pathologies pour cette catégorie
            $pathologies = $pathologiesParCategorie[$categorieData['code']] ?? [];
            $pathologiesToCreate = [];

            foreach ($pathologies as $pathologieName) {
                $isGrave = in_array($categorieData['code'], ['PATH_INFECT', 'PATH_CARD', 'PATH_NEURO', 'PATH_CANCER']);

                $pathologiesToCreate[] = [
                    'name' => $pathologieName,
                    'slug' => Str::slug($pathologieName),
                    'description' => 'Pathologie: ' . $pathologieName,
                    'status' => true,
                    'gravite' => $isGrave,
                    'seuil_alerte_epidemique' => $isGrave ? rand(5, 20) : null,
                    'categorie_pathologie_id' => $categorie->id,
                    'created_by' => $createdBy,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            // Insérer les pathologies par lot
            if (!empty($pathologiesToCreate)) {
                foreach (array_chunk($pathologiesToCreate, $this->batchSize) as $chunk) {
                    DB::table('pathologies')->insert($chunk);
                }

                // Associer les pathologies aux départements
                if ($departments->count() > 0) {
                    $createdPathologies = Pathologie::where('categorie_pathologie_id', $categorie->id)->get();
                    foreach ($createdPathologies as $pathologie) {
                        $randomDepartments = $departments->random(min(4, $departments->count()));
                        foreach ($randomDepartments as $department) {
                            DB::table('pathologie_department')->insert([
                                'pathologie_id' => $pathologie->id,
                                'department_id' => $department->id,
                                'is_active' => true,
                                'created_at' => now(),
                                'updated_at' => now(),
                            ]);
                        }
                    }
                }
            }

            $progressBar->advance();
        }

        $progressBar->finish();
        $this->command->newLine();
    }

    /**
     * Afficher les statistiques de génération
     */
    private function displayStatistics(): void
    {
        $this->command->newLine();
        $this->command->info('📊 Statistiques de génération:');

        // Statistiques des symptômes
        $totalCategoriesSymptomes = CategorieSymptome::count();
        $totalSymptomes = Symptome::count();
        $this->command->line("   • Catégories de symptômes: {$totalCategoriesSymptomes}");
        $this->command->line("   • Total symptômes: {$totalSymptomes}");

        // Statistiques des plaintes
        $totalCategoriesPlaintes = CategoriePlainte::count();
        $totalPlaintes = Plainte::count();
        $this->command->line("   • Catégories de plaintes: {$totalCategoriesPlaintes}");
        $this->command->line("   • Total plaintes: {$totalPlaintes}");

        // Statistiques des pathologies
        $totalCategoriesPathologies = CategoriePathologie::count();
        $totalPathologies = Pathologie::count();
        $totalPathologiesGraves = Pathologie::where('gravite', true)->count();
        $this->command->line("   • Catégories de pathologies: {$totalCategoriesPathologies}");
        $this->command->line("   • Total pathologies: {$totalPathologies}");
        $this->command->line("   • Pathologies graves: {$totalPathologiesGraves}");

        // Statistiques globales
        $totalElements = $totalSymptomes + $totalPlaintes + $totalPathologies;
        $this->command->newLine();
        $this->command->info("   🎯 Total d'éléments générés: {$totalElements}");
    }
}
