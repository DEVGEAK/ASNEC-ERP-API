<?php

namespace Asnec\Etablissement\App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Asnec\Referentiels\App\Models\CategoriePrestation;
use Asnec\Referentiels\App\Models\Prestation;
use Asnec\Referentiels\App\Models\Role;
use Asnec\Referentiels\App\Models\Permission;

class DemoEtablissementCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'demo:etablissement {--force : Force l\'exécution sans confirmation}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Génère des données de démonstration pour le module établissement (années scolaires, cycles, niveaux, classes, matières, périodes, agents)';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('');
        $this->info('╔══════════════════════════════════════════════════════════════╗');
        $this->info('║   🏫  GÉNÉRATION DES DONNÉES DE DÉMONSTRATION ÉTABLISSEMENT  ║');
        $this->info('╚══════════════════════════════════════════════════════════════╝');
        $this->info('');

        $this->warn('⚠️  ATTENTION : Cette commande va générer des données de test dans votre base de données.');
        $this->info('');
        $this->info('📋 Données qui seront créées :');
        $this->info('   • 2 années scolaires');
        $this->info('   • 3 cycles (Primaire, Collège, Lycée)');
        $this->info('   • 7 niveaux (6ème, 5ème, 4ème, 3ème, 2nde, 1ère, Terminale)');
        $this->info('   • 9 classes (par niveau)');
        $this->info('   • 10 matières');
        $this->info('   • Associations niveaux-matieres avec coefficients');
        $this->info('   • 6 périodes (trimestres et semestres)');
        $this->info('   • Mise à jour des agents avec type');
        $this->info('   • Associations agent_department avec classes et matières');
        $this->info('   • Catégorie "Frais" et 6 prestations (3 SERVICE + 3 ARTICLE)');
        $this->info('   • 2 départements');
        $this->info('   • 2 rôles (System, Admin-Etablissement)');
        $this->info('   • 2 utilisateurs avec agents');
        $this->info('   • Affectations agent_department et permissions');
        $this->info('');

        // Vérifier si l'option --force est passée
        if (!$this->option('force')) {
            if (!$this->confirm('Voulez-vous continuer ?', false)) {
                $this->warn('❌ Opération annulée par l\'utilisateur.');
                return 0;
            }
        }

        $this->info('');
        $this->info('🚀 Démarrage de la génération...');
        $this->info('');

        try {
            DB::beginTransaction();

            // 1. Créer 2 départements
            $this->info('🏛️  Création des départements...');
            $departments = $this->createDepartments();
            $this->info('✅ ' . count($departments) . ' départements créés');
            
            // Utiliser le premier département pour les données existantes
            $department = (object) $departments[0];

            // 2. Créer les années scolaires
            $anneesScolaires = $this->createAnneesScolaires($department->id);
            $this->info('✅ Années scolaires créées : ' . count($anneesScolaires));

            // 3. Créer les cycles
            $cycles = $this->createCycles();
            $this->info('✅ Cycles créés : ' . count($cycles));

            // 4. Créer les niveaux
            $niveaux = $this->createNiveaux($cycles);
            $this->info('✅ Niveaux créés : ' . count($niveaux));

            // 5. Créer les classes
            $classes = $this->createClasses($department->id, $niveaux);
            $this->info('✅ Classes créées : ' . count($classes));

            // 6. Créer les matières
            $matieres = $this->createMatieres();
            $this->info('✅ Matières créées : ' . count($matieres));

            // 7. Créer les associations niveaux-matieres
            $niveauxMatieres = $this->createNiveauxMatieres($niveaux, $matieres);
            $this->info('✅ Associations niveaux-matieres créées : ' . count($niveauxMatieres));

            // 8. Créer les périodes
            $periodes = $this->createPeriodes($anneesScolaires);
            $this->info('✅ Périodes créées : ' . count($periodes));

            // 9. Mettre à jour les agents avec type
            $agentsUpdated = $this->updateAgentsType();
            $this->info('✅ Agents mis à jour avec type : ' . $agentsUpdated);

            // 10. Mettre à jour agent_department avec classes et matières
            $agentDepartmentsUpdated = $this->updateAgentDepartments($classes, $matieres);
            $this->info('✅ Associations agent_department mises à jour : ' . $agentDepartmentsUpdated);

            // 11. Créer les prestations pour l'établissement
            $prestationsCount = $this->createPrestationsEtablissement();
            $this->info('✅ Prestations pour l\'établissement créées : ' . $prestationsCount);

            // 12. Créer les rôles
            $this->info('👥 Création des rôles...');
            $roles = $this->createRoles();
            $this->info('✅ ' . count($roles) . ' rôles créés');

            // 13. Assigner les permissions aux rôles
            $this->info('🔗 Assignment des permissions aux rôles...');
            $this->assignPermissionsToRoles($roles);
            $this->info('✅ Permissions assignées aux rôles');

            // 14. Créer les utilisateurs et agents
            $this->info('👤 Création des utilisateurs et agents...');
            $usersAgents = $this->createUsersAndAgents($roles);
            $this->info('✅ ' . count($usersAgents) . ' utilisateurs et agents créés');

            // 15. Assigner les rôles aux utilisateurs
            $this->info('🔗 Assignment des rôles aux utilisateurs...');
            $this->assignRolesToUsers($usersAgents);
            $this->info('✅ Rôles assignés aux utilisateurs');

            // 16. Affecter les agents aux départements
            $this->info('🔗 Affectation des agents aux départements...');
            $this->assignAgentsToDepartments($usersAgents, $departments);
            $this->info('✅ Agents affectés aux départements');

            DB::commit();

            $this->info('');
            $this->newLine();
            $this->info('╔══════════════════════════════════════════════════════════════╗');
            $this->info('║             ✅  GÉNÉRATION RÉUSSIE !                         ║');
            $this->info('╚══════════════════════════════════════════════════════════════╝');
            $this->info('');
            $this->info('💡 Les données de démonstration ont été générées avec succès.');
            $this->info('   Vous pouvez maintenant les utiliser pour tester l\'application.');
            $this->info('');

            return 0;
        } catch (\Exception $e) {
            DB::rollBack();
            $this->error('');
            $this->error('❌ Une erreur est survenue lors de la génération des données :');
            $this->error('   ' . $e->getMessage());
            $this->error('');
            $this->error('📍 Fichier : ' . $e->getFile());
            $this->error('📍 Ligne : ' . $e->getLine());
            $this->error('');
            if ($this->option('verbose')) {
                $this->error($e->getTraceAsString());
            }
            return 1;
        }
    }

    /**
     * Créer 2 départements
     */
    private function createDepartments(): array
    {
        $departmentsData = [
            [
                'code_department_sys' => 'DEPT-ETAB-001',
                'code_department' => 'ETAB-001',
                'name' => 'Établissement Primaire',
                'slug' => 'etablissement-primaire',
                'type' => 'SERVICE',
                'status' => true,
                'visible_acceuil' => true,
                'status_system' => true,
            ],
            [
                'code_department_sys' => 'DEPT-ETAB-002',
                'code_department' => 'ETAB-002',
                'name' => 'Établissement Secondaire',
                'slug' => 'etablissement-secondaire',
                'type' => 'SERVICE',
                'status' => true,
                'visible_acceuil' => true,
                'status_system' => true,
            ],
        ];

        $departments = [];
        foreach ($departmentsData as $deptData) {
            // Vérifier si le département existe déjà
            $existing = DB::table('departments')
                ->where('code_department_sys', $deptData['code_department_sys'])
                ->orWhere('name', $deptData['name'])
                ->first();

            if ($existing) {
                $departments[] = (array) $existing;
                $this->warn('   ⚠️  Le département "' . $deptData['name'] . '" existe déjà. Utilisation de l\'existant.');
            } else {
                $departmentId = DB::table('departments')->insertGetId(array_merge($deptData, [
                    'created_at' => now(),
                    'updated_at' => now(),
                ]));
                $department = DB::table('departments')->where('id', $departmentId)->first();
                $departments[] = (array) $department;
            }
        }

        return $departments;
    }

    /**
     * Créer les années scolaires
     */
    private function createAnneesScolaires(int $departmentId): array
    {
        $annees = [
            [
                'libelle' => '2023-2024',
                'description' => 'Année scolaire 2023-2024',
                'date_debut' => '2023-09-01',
                'date_fin' => '2024-06-30',
                'status' => false,
            ],
            [
                'libelle' => '2024-2025',
                'description' => 'Année scolaire 2024-2025',
                'date_debut' => '2024-09-01',
                'date_fin' => '2025-06-30',
                'status' => true,
            ],
        ];

        $created = [];
        foreach ($annees as $annee) {
            $existing = DB::table('annees_scolaires')
                ->where('libelle', $annee['libelle'])
                ->where('department_id', $departmentId)
                ->first();

            if (!$existing) {
                $id = DB::table('annees_scolaires')->insertGetId([
                    'department_id' => $departmentId,
                    'libelle' => $annee['libelle'],
                    'description' => $annee['description'],
                    'date_debut' => $annee['date_debut'],
                    'date_fin' => $annee['date_fin'],
                    'status' => $annee['status'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $created[] = ['id' => $id, 'libelle' => $annee['libelle']];
            } else {
                $created[] = ['id' => $existing->id, 'libelle' => $annee['libelle']];
            }
        }

        return $created;
    }

    /**
     * Créer les cycles
     */
    private function createCycles(): array
    {
        $cycles = [
            ['libelle' => 'Primaire', 'description' => 'Cycle primaire', 'status' => true],
            ['libelle' => 'Collège', 'description' => 'Cycle collège', 'status' => true],
            ['libelle' => 'Lycée', 'description' => 'Cycle lycée', 'status' => true],
        ];

        $created = [];
        foreach ($cycles as $cycle) {
            $existing = DB::table('cycles')
                ->where('libelle', $cycle['libelle'])
                ->first();

            if (!$existing) {
                $id = DB::table('cycles')->insertGetId([
                    'libelle' => $cycle['libelle'],
                    'description' => $cycle['description'],
                    'status' => $cycle['status'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $created[] = ['id' => $id, 'libelle' => $cycle['libelle']];
            } else {
                $created[] = ['id' => $existing->id, 'libelle' => $cycle['libelle']];
            }
        }

        return $created;
    }

    /**
     * Créer les niveaux
     */
    private function createNiveaux(array $cycles): array
    {
        $cycleIds = array_column($cycles, 'id');
        $cycleLibelles = array_column($cycles, 'libelle', 'id');

        $niveaux = [
            ['cycle_libelle' => 'Collège', 'libelle' => '6ème', 'description' => 'Niveau 6ème', 'status' => true],
            ['cycle_libelle' => 'Collège', 'libelle' => '5ème', 'description' => 'Niveau 5ème', 'status' => true],
            ['cycle_libelle' => 'Collège', 'libelle' => '4ème', 'description' => 'Niveau 4ème', 'status' => true],
            ['cycle_libelle' => 'Collège', 'libelle' => '3ème', 'description' => 'Niveau 3ème', 'status' => true],
            ['cycle_libelle' => 'Lycée', 'libelle' => '2nde', 'description' => 'Niveau 2nde', 'status' => true],
            ['cycle_libelle' => 'Lycée', 'libelle' => '1ère', 'description' => 'Niveau 1ère', 'status' => true],
            ['cycle_libelle' => 'Lycée', 'libelle' => 'Terminale', 'description' => 'Niveau Terminale', 'status' => true],
        ];

        $created = [];
        foreach ($niveaux as $niveau) {
            $cycleId = null;
            foreach ($cycles as $cycle) {
                if ($cycle['libelle'] === $niveau['cycle_libelle']) {
                    $cycleId = $cycle['id'];
                    break;
                }
            }

            if (!$cycleId) {
                continue;
            }

            $existing = DB::table('niveaux')
                ->where('libelle', $niveau['libelle'])
                ->where('cycle_id', $cycleId)
                ->first();

            if (!$existing) {
                $id = DB::table('niveaux')->insertGetId([
                    'cycle_id' => $cycleId,
                    'libelle' => $niveau['libelle'],
                    'description' => $niveau['description'],
                    'status' => $niveau['status'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $created[] = ['id' => $id, 'libelle' => $niveau['libelle'], 'cycle_id' => $cycleId];
            } else {
                $created[] = ['id' => $existing->id, 'libelle' => $niveau['libelle'], 'cycle_id' => $cycleId];
            }
        }

        return $created;
    }

    /**
     * Créer les classes
     */
    private function createClasses(int $departmentId, array $niveaux): array
    {
        $classes = [
            ['niveau_libelle' => '6ème', 'libelle' => '6ème A', 'description' => 'Classe de 6ème A', 'status' => true],
            ['niveau_libelle' => '6ème', 'libelle' => '6ème B', 'description' => 'Classe de 6ème B', 'status' => true],
            ['niveau_libelle' => '5ème', 'libelle' => '5ème A', 'description' => 'Classe de 5ème A', 'status' => true],
            ['niveau_libelle' => '5ème', 'libelle' => '5ème B', 'description' => 'Classe de 5ème B', 'status' => true],
            ['niveau_libelle' => '4ème', 'libelle' => '4ème A', 'description' => 'Classe de 4ème A', 'status' => true],
            ['niveau_libelle' => '3ème', 'libelle' => '3ème A', 'description' => 'Classe de 3ème A', 'status' => true],
            ['niveau_libelle' => '2nde', 'libelle' => '2nde A', 'description' => 'Classe de 2nde A', 'status' => true],
            ['niveau_libelle' => '1ère', 'libelle' => '1ère S', 'description' => 'Classe de 1ère S', 'status' => true],
            ['niveau_libelle' => 'Terminale', 'libelle' => 'Terminale S', 'description' => 'Classe de Terminale S', 'status' => true],
        ];

        $created = [];
        foreach ($classes as $classe) {
            $niveauId = null;
            foreach ($niveaux as $niveau) {
                if ($niveau['libelle'] === $classe['niveau_libelle']) {
                    $niveauId = $niveau['id'];
                    break;
                }
            }

            if (!$niveauId) {
                continue;
            }

            $existing = DB::table('classes')
                ->where('libelle', $classe['libelle'])
                ->where('department_id', $departmentId)
                ->where('niveau_id', $niveauId)
                ->first();

            if (!$existing) {
                $id = DB::table('classes')->insertGetId([
                    'department_id' => $departmentId,
                    'niveau_id' => $niveauId,
                    'libelle' => $classe['libelle'],
                    'description' => $classe['description'],
                    'status' => $classe['status'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $created[] = ['id' => $id, 'libelle' => $classe['libelle'], 'niveau_id' => $niveauId];
            } else {
                $created[] = ['id' => $existing->id, 'libelle' => $classe['libelle'], 'niveau_id' => $niveauId];
            }
        }

        return $created;
    }

    /**
     * Créer les matières
     */
    private function createMatieres(): array
    {
        $matieres = [
            ['libelle' => 'Mathématiques', 'description' => 'Mathématiques', 'status' => true],
            ['libelle' => 'Français', 'description' => 'Français', 'status' => true],
            ['libelle' => 'Anglais', 'description' => 'Anglais', 'status' => true],
            ['libelle' => 'Histoire-Géographie', 'description' => 'Histoire-Géographie', 'status' => true],
            ['libelle' => 'Sciences de la Vie et de la Terre (SVT)', 'description' => 'SVT', 'status' => true],
            ['libelle' => 'Physique-Chimie', 'description' => 'Physique-Chimie', 'status' => true],
            ['libelle' => 'Éducation Physique et Sportive (EPS)', 'description' => 'EPS', 'status' => true],
            ['libelle' => 'Arts Plastiques', 'description' => 'Arts Plastiques', 'status' => true],
            ['libelle' => 'Musique', 'description' => 'Musique', 'status' => true],
            ['libelle' => 'Technologie', 'description' => 'Technologie', 'status' => true],
        ];

        $created = [];
        foreach ($matieres as $matiere) {
            $existing = DB::table('matieres')
                ->where('libelle', $matiere['libelle'])
                ->first();

            if (!$existing) {
                $id = DB::table('matieres')->insertGetId([
                    'libelle' => $matiere['libelle'],
                    'description' => $matiere['description'],
                    'status' => $matiere['status'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $created[] = ['id' => $id, 'libelle' => $matiere['libelle']];
            } else {
                $created[] = ['id' => $existing->id, 'libelle' => $matiere['libelle']];
            }
        }

        return $created;
    }

    /**
     * Créer les associations niveaux-matieres
     */
    private function createNiveauxMatieres(array $niveaux, array $matieres): array
    {
        $coefficients = [
            'Mathématiques' => ['6ème' => 3, '5ème' => 3, '4ème' => 3, '3ème' => 3, '2nde' => 4, '1ère' => 4, 'Terminale' => 4],
            'Français' => ['6ème' => 4, '5ème' => 4, '4ème' => 4, '3ème' => 4, '2nde' => 4, '1ère' => 4, 'Terminale' => 4],
            'Anglais' => ['6ème' => 2, '5ème' => 2, '4ème' => 2, '3ème' => 2, '2nde' => 3, '1ère' => 3, 'Terminale' => 3],
            'Histoire-Géographie' => ['6ème' => 2, '5ème' => 2, '4ème' => 2, '3ème' => 2],
            'Sciences de la Vie et de la Terre (SVT)' => ['6ème' => 1.5, '5ème' => 1.5, '4ème' => 1.5, '3ème' => 1.5],
            'Physique-Chimie' => ['2nde' => 3, '1ère' => 3, 'Terminale' => 3],
            'Éducation Physique et Sportive (EPS)' => ['6ème' => 1, '5ème' => 1, '4ème' => 1, '3ème' => 1, '2nde' => 1, '1ère' => 1, 'Terminale' => 1],
            'Arts Plastiques' => ['6ème' => 1, '5ème' => 1],
            'Musique' => ['6ème' => 1, '5ème' => 1],
            'Technologie' => ['6ème' => 1, '5ème' => 1, '4ème' => 1, '3ème' => 1],
        ];

        $created = [];
        foreach ($matieres as $matiere) {
            $matiereLibelle = $matiere['libelle'];
            $matiereId = $matiere['id'];

            if (!isset($coefficients[$matiereLibelle])) {
                continue;
            }

            foreach ($niveaux as $niveau) {
                $niveauLibelle = $niveau['libelle'];
                $niveauId = $niveau['id'];

                if (!isset($coefficients[$matiereLibelle][$niveauLibelle])) {
                    continue;
                }

                $coefficient = $coefficients[$matiereLibelle][$niveauLibelle];

                $existing = DB::table('niveaux_matieres')
                    ->where('niveau_id', $niveauId)
                    ->where('matiere_id', $matiereId)
                    ->first();

                if (!$existing) {
                    $id = DB::table('niveaux_matieres')->insertGetId([
                        'niveau_id' => $niveauId,
                        'matiere_id' => $matiereId,
                        'coefficient' => $coefficient,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                    $created[] = ['id' => $id];
                } else {
                    $created[] = ['id' => $existing->id];
                }
            }
        }

        return $created;
    }

    /**
     * Créer les périodes
     */
    private function createPeriodes(array $anneesScolaires): array
    {
        $periodes = [
            ['annee_libelle' => '2023-2024', 'libelle' => '1er Trimestre', 'description' => 'Premier trimestre', 'status' => false],
            ['annee_libelle' => '2023-2024', 'libelle' => '2ème Trimestre', 'description' => 'Deuxième trimestre', 'status' => false],
            ['annee_libelle' => '2023-2024', 'libelle' => '3ème Trimestre', 'description' => 'Troisième trimestre', 'status' => false],
            ['annee_libelle' => '2024-2025', 'libelle' => '1er Semestre', 'description' => 'Premier semestre', 'status' => true],
            ['annee_libelle' => '2024-2025', 'libelle' => '2ème Semestre', 'description' => 'Deuxième semestre', 'status' => true],
            ['annee_libelle' => '2024-2025', 'libelle' => '1er Trimestre', 'description' => 'Premier trimestre', 'status' => false],
        ];

        $created = [];
        foreach ($periodes as $periode) {
            $anneeId = null;
            foreach ($anneesScolaires as $annee) {
                if ($annee['libelle'] === $periode['annee_libelle']) {
                    $anneeId = $annee['id'];
                    break;
                }
            }

            if (!$anneeId) {
                continue;
            }

            $existing = DB::table('periodes')
                ->where('libelle', $periode['libelle'])
                ->where('annee_scolaire_id', $anneeId)
                ->first();

            if (!$existing) {
                $id = DB::table('periodes')->insertGetId([
                    'annee_scolaire_id' => $anneeId,
                    'libelle' => $periode['libelle'],
                    'description' => $periode['description'],
                    'status' => $periode['status'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $created[] = ['id' => $id, 'libelle' => $periode['libelle']];
            } else {
                $created[] = ['id' => $existing->id, 'libelle' => $periode['libelle']];
            }
        }

        return $created;
    }

    /**
     * Mettre à jour les agents avec type
     */
    private function updateAgentsType(): int
    {
        // Vérifier si la colonne type existe
        if (!DB::getSchemaBuilder()->hasColumn('agents', 'type')) {
            $this->warn('⚠️  La colonne "type" n\'existe pas dans la table agents. Exécutez d\'abord les migrations.');
            return 0;
        }

        // Mettre à jour quelques agents avec différents types
        $agents = DB::table('agents')
            ->whereNull('type')
            ->orWhere('type', 'Autre')
            ->limit(10)
            ->get();

        $updated = 0;
        $types = ['Enseignant', 'Personnel_Administratif', 'Autre'];
        
        foreach ($agents as $index => $agent) {
            $type = $types[$index % count($types)];
            DB::table('agents')
                ->where('id', $agent->id)
                ->update(['type' => $type]);
            $updated++;
        }

        return $updated;
    }

    /**
     * Mettre à jour agent_department avec classes et matières
     */
    private function updateAgentDepartments(array $classes, array $matieres): int
    {
        // Vérifier si les colonnes existent
        if (!DB::getSchemaBuilder()->hasColumn('agent_department', 'classe_id') || 
            !DB::getSchemaBuilder()->hasColumn('agent_department', 'matiere_id')) {
            $this->warn('⚠️  Les colonnes "classe_id" et "matiere_id" n\'existent pas dans la table agent_department. Exécutez d\'abord les migrations.');
            return 0;
        }

        // Récupérer quelques agents de type Enseignant
        $agents = DB::table('agents')
            ->where('type', 'Enseignant')
            ->orWhereNull('type')
            ->limit(5)
            ->get();

        if ($agents->isEmpty()) {
            $this->warn('⚠️  Aucun agent trouvé pour mise à jour.');
            return 0;
        }

        $updated = 0;
        foreach ($agents as $index => $agent) {
            // Récupérer un agent_department existant pour cet agent
            $agentDepartment = DB::table('agent_department')
                ->where('agent_id', $agent->id)
                ->first();

            if ($agentDepartment) {
                // Assigner une classe et une matière aléatoires
                $classe = $classes[array_rand($classes)];
                $matiere = $matieres[array_rand($matieres)];

                DB::table('agent_department')
                    ->where('id', $agentDepartment->id)
                    ->update([
                        'classe_id' => $classe['id'],
                        'matiere_id' => $matiere['id'],
                        'updated_at' => now(),
                    ]);
                $updated++;
            }
        }

        return $updated;
    }

    /**
     * Créer les prestations pour l'établissement (Frais d'inscription, etc.)
     */
    private function createPrestationsEtablissement(): int
    {
        // Récupérer le premier utilisateur pour created_by
        $user = DB::table('users')->first();
        $userId = $user ? $user->id : null;

        // Créer la catégorie "Frais" dans categorie_prestations
        $categorieFrais = CategoriePrestation::firstOrCreate(
            ['name' => 'Frais'],
            [
                'type' => 'SERVICE',
                'created_by' => $userId,
            ]
        );

        $prestationsCount = 0;

        // Créer 3 prestations de type SERVICE
        $servicesNames = [
            'Frais d\'inscription',
            'Frais de réinscription',
            'Frais scolaire'
        ];

        foreach ($servicesNames as $serviceName) {
            $prestation = Prestation::firstOrCreate(
                [
                    'name' => $serviceName,
                    'module' => 'ENTREPRISE',
                    'type' => 'SERVICE',
                ],
                [
                    'designation_commerciale' => $serviceName,
                    'description' => $serviceName . ' - Catégorie Frais',
                    'categorie_prestation_id' => $categorieFrais->id,
                    'prix' => 50000, // Prix par défaut en centimes (500 FCFA)
                    'prix_achat' => 0,
                    'is_active' => true,
                    'destine_vente' => true,
                    'acompte_autorise' => true,
                    'tag' => 'PRESTATION',
                    'created_by' => $userId,
                ]
            );

            $prestationsCount++;
        }

        // Créer 3 prestations de type ARTICLE
        $articlesNames = [
            'Papier Ram',
            'Livres',
            'Boite de crée'
        ];

        foreach ($articlesNames as $articleName) {
            $prestation = Prestation::firstOrCreate(
                [
                    'name' => $articleName,
                    'module' => 'ENTREPRISE',
                    'type' => 'ARTICLE',
                ],
                [
                    'designation_commerciale' => $articleName,
                    'description' => $articleName . ' - Catégorie Frais',
                    'categorie_prestation_id' => $categorieFrais->id,
                    'prix' => 10000, // Prix par défaut en centimes (100 FCFA)
                    'prix_achat' => 5000,
                    'is_active' => true,
                    'destine_vente' => true,
                    'acompte_autorise' => true,
                    'tag' => 'PRESTATION',
                    'created_by' => $userId,
                ]
            );

            $prestationsCount++;
        }

        return $prestationsCount;
    }

    /**
     * Créer les rôles
     */
    private function createRoles(): array
    {
        $rolesData = [
            ['name' => 'System', 'description' => 'Administrateur Système', 'code_role_sys' => 'SYS-ADM'],
            ['name' => 'Admin-Etablissement', 'description' => 'Administrateur Établissement', 'code_role_sys' => 'ADM-ETAB'],
        ];

        $roles = [];
        foreach ($rolesData as $roleData) {
            // Vérifier si le rôle existe déjà
            $existingRole = Role::where('code_role_sys', $roleData['code_role_sys'])->first();
            if ($existingRole) {
                $roles[$roleData['name']] = $existingRole;
                $this->warn('   ⚠️  Le rôle "' . $roleData['name'] . '" existe déjà. Utilisation de l\'existant.');
            } else {
                $role = Role::create($roleData);
                $roles[$roleData['name']] = $role;
            }
        }

        return $roles;
    }

    /**
     * Assigner les permissions aux rôles
     */
    private function assignPermissionsToRoles(array $roles): void
    {
        $allPermissions = Permission::all();

        // System : toutes les permissions
        if (isset($roles['System'])) {
            $roles['System']->permissions()->sync($allPermissions->pluck('id'));
        }

        // Admin-Etablissement : permissions d'administration établissement
        if (isset($roles['Admin-Etablissement'])) {
            $adminEtablissementPermissions = Permission::whereIn('slug', [
                'menu-user', 'list-user', 'create-user', 'update-user', 'delete-user', 'show-user',
                'menu-role', 'list-role', 'create-role', 'update-role', 'delete-role', 'show-role',
                'menu-permission', 'list-permission',
                'menu-admin', 'dash-sic', 'admin-system', 'admin-referentiel'
            ])->pluck('id');
            $roles['Admin-Etablissement']->permissions()->sync($adminEtablissementPermissions);
        }
    }

    /**
     * Créer les utilisateurs et agents
     */
    private function createUsersAndAgents(array $roles): array
    {
        $usersAgents = [];

        $usersData = [
            [
                'role_name' => 'System',
                'nom' => 'Martin',
                'prenom' => 'Pierre',
                'sexe' => 'M',
                'username' => 'system',
                'email' => 'system@etablissement-demo.com',
            ],
            [
                'role_name' => 'Admin-Etablissement',
                'nom' => 'Bernard',
                'prenom' => 'Marie',
                'sexe' => 'F',
                'username' => 'admin-etablissement',
                'email' => 'admin-etablissement@etablissement-demo.com',
            ],
        ];

        foreach ($usersData as $userData) {
            $roleName = $userData['role_name'];
            $role = $roles[$roleName] ?? null;
            
            if (!$role) {
                $this->warn('   ⚠️  Le rôle "' . $roleName . '" n\'existe pas. Passage...');
                continue;
            }

            // Créer une personne
            $personneId = $this->createPersonne($userData);
            
            // Créer un agent
            $agentId = DB::table('agents')->insertGetId([
                'personne_id' => $personneId,
                'type' => 'ENSEIGNANT', // Type par défaut
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Créer un utilisateur
            $email = $userData['email'];
            
            // Vérifier si l'utilisateur existe déjà
            $existingUser = DB::table('users')->where('email', $email)->first();
            if ($existingUser) {
                $this->warn('   ⚠️  L\'utilisateur "' . $email . '" existe déjà. Utilisation de l\'existant.');
                $userId = $existingUser->id;
                // Mettre à jour l'agent_id si nécessaire
                if (!$existingUser->agent_id) {
                    DB::table('users')->where('id', $userId)->update(['agent_id' => $agentId]);
                } else {
                    $agentId = $existingUser->agent_id;
                }
            } else {
                $userId = DB::table('users')->insertGetId([
                    'username' => $userData['username'],
                    'email' => $email,
                    'email_verified_at' => now(),
                    'password' => Hash::make('password'),
                    'pin' => Hash::make('123456'),
                    'agent_id' => $agentId,
                    'remember_token' => null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            $usersAgents[] = [
                'user_id' => $userId,
                'agent_id' => $agentId,
                'role_id' => $role->id,
                'role_name' => $roleName,
                'email' => $email,
            ];
        }

        return $usersAgents;
    }

    /**
     * Créer une personne
     */
    private function createPersonne(array $userData): int
    {
        // Vérifier si la personne existe déjà
        $existingPersonne = DB::table('personnes')
            ->where('nom', $userData['nom'])
            ->where('prenom', $userData['prenom'])
            ->first();

        if ($existingPersonne) {
            return $existingPersonne->id;
        }

        // Générer un numéro de référence unique
        $refSysteme = 'REF-ETAB-' . strtoupper(substr($userData['role_name'], 0, 3)) . '-' . rand(1000, 9999);
        $refPays = 'REFPAYS-ETAB-' . rand(1000, 9999);
        $numeroPiece = 'CG-ETAB-' . rand(100000, 999999);

        $personneId = DB::table('personnes')->insertGetId([
            'nom' => $userData['nom'],
            'ref_systeme' => $refSysteme,
            'ref_pays' => $refPays,
            'prenom' => $userData['prenom'],
            'date_naissance' => now()->subYears(rand(25, 50))->format('Y-m-d'),
            'lieu_naissance' => 'Brazzaville',
            'sexe' => $userData['sexe'],
            'groupe_sanguin' => ['A+', 'B+', 'AB+', 'O+'][rand(0, 3)],
            'statut_vie' => 'en vie',
            'nom_pere' => $userData['nom'],
            'prenom_pere' => 'Père',
            'nom_mere' => $userData['nom'],
            'prenom_mere' => 'Mère',
            'type_piece_identite' => 'CNI',
            'numero_piece_identite' => $numeroPiece,
            'created_by' => null,
            'updated_by' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $personneId;
    }

    /**
     * Assigner les rôles aux utilisateurs
     */
    private function assignRolesToUsers(array $usersAgents): void
    {
        foreach ($usersAgents as $userAgent) {
            // Vérifier si l'association existe déjà
            $existing = DB::table('user_role')
                ->where('user_id', $userAgent['user_id'])
                ->where('role_id', $userAgent['role_id'])
                ->first();

            if (!$existing) {
                DB::table('user_role')->insert([
                    'user_id' => $userAgent['user_id'],
                    'role_id' => $userAgent['role_id'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    /**
     * Affecter les agents aux départements
     */
    private function assignAgentsToDepartments(array $usersAgents, array $departments): void
    {
        foreach ($usersAgents as $index => $userAgent) {
            // Assigner chaque agent à un département (en alternance)
            $department = $departments[$index % count($departments)];
            
            // Vérifier si l'affectation existe déjà
            $existing = DB::table('agent_department')
                ->where('agent_id', $userAgent['agent_id'])
                ->where('department_id', $department['id'])
                ->whereNull('end_date')
                ->first();

            if (!$existing) {
                DB::table('agent_department')->insert([
                    'agent_id' => $userAgent['agent_id'],
                    'department_id' => $department['id'],
                    'start_date' => now()->format('Y-m-d'),
                    'end_date' => null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }
}

