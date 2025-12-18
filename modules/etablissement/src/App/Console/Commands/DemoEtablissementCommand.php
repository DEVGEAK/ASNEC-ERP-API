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
     * Stockage des classes et périodes sélectionnées pour la démo
     */
    private $selectedClassesForDemo = [];
    private $selectedPeriodesForDemo = [];
    private $selectedMatiereForDemo = '';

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
        $this->info('   • Élèves (au moins 7 par classe)');
        $this->info('   • Inscriptions pour ces élèves (année scolaire active)');
        $this->info('   • Évaluations (devoir et composition) avec notes');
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
            
            // Utiliser le premier département comme fallback
            $defaultDepartment = (object) $departments[0];
            $defaultDepartmentId = $defaultDepartment->id;

            // 2. Créer les rôles (AVANT les utilisateurs)
            $this->info('👥 Création des rôles...');
            $roles = $this->createRoles();
            $this->info('✅ ' . count($roles) . ' rôles créés');

            // 3. Assigner les permissions aux rôles
            $this->info('🔗 Assignment des permissions aux rôles...');
            $this->assignPermissionsToRoles($roles);
            $this->info('✅ Permissions assignées aux rôles');

            // 4. Créer les utilisateurs et agents (AVANT de vérifier system)
            $this->info('👤 Création des utilisateurs et agents...');
            $usersAgents = $this->createUsersAndAgents($roles);
            $this->info('✅ ' . count($usersAgents) . ' utilisateurs et agents créés');

            // 5. Assigner les rôles aux utilisateurs
            $this->info('🔗 Assignment des rôles aux utilisateurs...');
            $this->assignRolesToUsers($usersAgents);
            $this->info('✅ Rôles assignés aux utilisateurs');

            // 6. Affecter les agents aux départements
            $this->info('🔗 Affectation des agents aux départements...');
            $this->assignAgentsToDepartments($usersAgents, $departments);
            $this->info('✅ Agents affectés aux départements');
            
            // 7. Vérifier et récupérer le department_id de l'utilisateur "system"
            $this->info('🔍 Vérification de l\'affectation de l\'utilisateur system...');
            $systemDepartmentId = $this->ensureSystemUserHasDepartment($defaultDepartmentId);
            
            if (!$systemDepartmentId) {
                $this->error('❌ Impossible de déterminer le département à utiliser.');
                return 1;
            }
            
            $this->info('✅ Département à utiliser : ID ' . $systemDepartmentId);
            
            // S'assurer que l'utilisateur system est bien affecté au bon département
            $this->ensureSystemUserDepartmentAfterCreation($systemDepartmentId, $usersAgents);

            // 8. Créer les années scolaires (utiliser le department_id de system)
            $anneesScolaires = $this->createAnneesScolaires($systemDepartmentId);
            $this->info('✅ Années scolaires créées : ' . count($anneesScolaires));

            // 9. Créer les cycles
            $cycles = $this->createCycles();
            $this->info('✅ Cycles créés : ' . count($cycles));

            // 10. Créer les niveaux
            $niveaux = $this->createNiveaux($cycles);
            $this->info('✅ Niveaux créés : ' . count($niveaux));

            // 11. Créer les classes (utiliser le department_id de system)
            $classes = $this->createClasses($systemDepartmentId, $niveaux);
            $this->info('✅ Classes créées : ' . count($classes));

            // 12. Créer les matières
            $matieres = $this->createMatieres();
            $this->info('✅ Matières créées : ' . count($matieres));

            // 13. Créer les associations niveaux-matieres
            $niveauxMatieres = $this->createNiveauxMatieres($niveaux, $matieres);
            $this->info('✅ Associations niveaux-matieres créées : ' . count($niveauxMatieres));

            // 14. Créer les périodes
            $periodes = $this->createPeriodes($anneesScolaires);
            $this->info('✅ Périodes créées : ' . count($periodes));

            // 15. Mettre à jour les agents avec type (seulement ceux qui n'ont pas encore de type spécifique)
            $agentsUpdated = $this->updateAgentsType();
            if ($agentsUpdated > 0) {
                $this->info('✅ Agents mis à jour avec type : ' . $agentsUpdated);
            } else {
                $this->info('✅ Tous les agents ont déjà un type spécifique (pas de mise à jour nécessaire)');
            }

            // 16. Mettre à jour agent_department avec classes et matières (utiliser les agents créés)
            $agentDepartmentsUpdated = $this->updateAgentDepartments($classes, $matieres, $usersAgents);
            $this->info('✅ Associations agent_department mises à jour : ' . $agentDepartmentsUpdated);

            // 17. Créer les prestations pour l'établissement
            $prestationsCount = $this->createPrestationsEtablissement();
            $this->info('✅ Prestations pour l\'établissement créées : ' . $prestationsCount);

            // 18. Créer les élèves (au moins 7 par classe) - utiliser le department_id de system
            $this->info('👨‍🎓 Création des élèves...');
            $eleves = $this->createEleves($systemDepartmentId, $classes);
            $this->info('✅ ' . count($eleves) . ' élèves créés');

            // 19. Créer les inscriptions pour les élèves (année scolaire active) - utiliser le department_id de system
            $this->info('📝 Création des inscriptions...');
            $anneeActive = collect($anneesScolaires)->firstWhere('status', true) ?? $anneesScolaires[0];
            $inscriptions = $this->createInscriptions($eleves, $anneeActive['id'], $systemDepartmentId, $classes);
            $this->info('✅ ' . count($inscriptions) . ' inscriptions créées');

            // 20. Créer les évaluations (devoir et composition) - utiliser le department_id de system
            $this->info('📊 Création des évaluations...');
            $periodesActives = collect($periodes)->where('status', true)->values()->all();
            if (empty($periodesActives)) {
                $periodesActives = array_slice($periodes, 0, 2);
            }
            $evaluations = $this->createEvaluations($systemDepartmentId, $classes, $matieres, $anneeActive['id'], $periodesActives);
            $this->info('✅ ' . count($evaluations) . ' évaluations créées');

            // 21. Créer les notes pour les évaluations
            $this->info('📝 Création des notes...');
            $notesCount = $this->createNotes($evaluations, $eleves);
            $this->info('✅ ' . $notesCount . ' notes créées');

            DB::commit();

            $this->info('');
            $this->newLine();
            $this->info('╔══════════════════════════════════════════════════════════════╗');
            $this->info('║             ✅  GÉNÉRATION RÉUSSIE !                         ║');
            
            // Afficher les informations pour la démo
            if (!empty($this->selectedClassesForDemo) && !empty($this->selectedPeriodesForDemo)) {
                $this->info('');
                $this->info('📌 INFORMATIONS POUR VOTRE DÉMO :');
                $this->info('');
                $this->info('   📚 Matière utilisée : ' . $this->selectedMatiereForDemo);
                $this->info('');
                foreach ($this->selectedClassesForDemo as $index => $classe) {
                    $periode = $this->selectedPeriodesForDemo[$index] ?? null;
                    if ($periode) {
                        $this->info('   🏫 Classe : ' . $classe['libelle'] . ' (ID: ' . $classe['id'] . ')');
                        $this->info('   📅 Période : ' . $periode['libelle'] . ' (ID: ' . $periode['id'] . ')');
                        $this->info('   📝 Évaluations : 2 devoirs + 1 composition');
                        $this->info('');
                    }
                }
            }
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
                $created[] = ['id' => $id, 'libelle' => $annee['libelle'], 'status' => $annee['status']];
            } else {
                // Si l'année existe mais n'a pas le bon statut, la mettre à jour si nécessaire
                if ($annee['status'] && !$existing->status) {
                    DB::table('annees_scolaires')
                        ->where('id', $existing->id)
                        ->update(['status' => true, 'updated_at' => now()]);
                }
                $created[] = ['id' => $existing->id, 'libelle' => $annee['libelle'], 'status' => $annee['status'] ? true : $existing->status];
            }
        }

        // S'assurer qu'il y a au moins une année scolaire active pour ce département
        $activeAnnee = collect($created)->firstWhere('status', true);
        if (!$activeAnnee) {
            // Activer la dernière année scolaire créée
            $lastAnnee = end($created);
            DB::table('annees_scolaires')
                ->where('id', $lastAnnee['id'])
                ->update(['status' => true, 'updated_at' => now()]);
            $lastAnnee['status'] = true;
            $this->warn('⚠️  Aucune année scolaire active trouvée. Activation de l\'année "' . $lastAnnee['libelle'] . '".');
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

        // Mettre à jour quelques agents avec différents types (chercher ceux avec type null ou 'Autre')
        $agents = DB::table('agents')
            ->where(function ($query) {
                $query->whereNull('type')
                    ->orWhere('type', 'Autre');
            })
            ->limit(10)
            ->get();

        if ($agents->isEmpty()) {
            $this->warn('⚠️  Aucun agent trouvé pour mise à jour (tous ont déjà un type spécifique).');
            return 0;
        }

        $updated = 0;
        $types = ['Enseignant', 'Personnel_Administratif', 'Enseignant', 'Enseignant', 'Enseignant']; // Plus d'enseignants
        
        foreach ($agents as $index => $agent) {
            $type = $types[$index % count($types)];
            DB::table('agents')
                ->where('id', $agent->id)
                ->update(['type' => $type, 'updated_at' => now()]);
            $updated++;
        }

        return $updated;
    }

    /**
     * Mettre à jour agent_department avec classes et matières
     */
    private function updateAgentDepartments(array $classes, array $matieres, array $usersAgents = []): int
    {
        // Vérifier si les colonnes existent
        if (!DB::getSchemaBuilder()->hasColumn('agent_department', 'classe_id') || 
            !DB::getSchemaBuilder()->hasColumn('agent_department', 'matiere_id')) {
            $this->warn('⚠️  Les colonnes "classe_id" et "matiere_id" n\'existent pas dans la table agent_department. Exécutez d\'abord les migrations.');
            return 0;
        }

        $updated = 0;
        $agentIdsProcessed = [];
        
        // D'abord, utiliser les agents créés dans cette commande (n'importe quel type)
        foreach ($usersAgents as $userAgent) {
            $agentId = $userAgent['agent_id'] ?? null;
            if (!$agentId) {
                continue;
            }
            
            // Vérifier que l'agent existe
            $agent = DB::table('agents')->where('id', $agentId)->first();
            if (!$agent) {
                continue;
            }
            
            // Récupérer un agent_department existant pour cet agent
            $agentDepartment = DB::table('agent_department')
                ->where('agent_id', $agentId)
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
                $agentIdsProcessed[] = $agentId;
            }
        }
        
        // Ensuite, mettre à jour d'autres agents (n'importe quel type, jusqu'à 5 au total)
        if ($updated < 5) {
            $agents = DB::table('agents')
                ->whereNotIn('id', $agentIdsProcessed)
                ->limit(5 - $updated)
                ->get();

            foreach ($agents as $agent) {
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
            
            // Créer un agent avec le type 'Enseignant' (les deux utilisateurs créés sont des enseignants pour les données de test)
            $agentId = DB::table('agents')->insertGetId([
                'personne_id' => $personneId,
                'type' => 'Enseignant',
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
     * S'assurer que l'utilisateur system a un département et retourner le department_id à utiliser
     */
    private function ensureSystemUserHasDepartment(int $defaultDepartmentId): ?int
    {
        // Récupérer l'utilisateur "system" par username
        $systemUser = DB::table('users')
            ->where('username', 'system')
            ->first();

        if (!$systemUser) {
            $this->warn('⚠️  Utilisateur avec username "system" non trouvé. Le département par défaut sera utilisé.');
            return $defaultDepartmentId;
        }

        if (!$systemUser->agent_id) {
            $this->warn('⚠️  L\'utilisateur "system" n\'a pas d\'agent associé. Le département par défaut sera utilisé.');
            return $defaultDepartmentId;
        }

        // Récupérer le département actif de l'agent system
        $agentDepartment = DB::table('agent_department')
            ->where('agent_id', $systemUser->agent_id)
            ->where(function ($query) {
                $query->whereNull('end_date')
                    ->orWhere('end_date', '>=', now()->format('Y-m-d'));
            })
            ->orderBy('start_date', 'desc')
            ->first();

        if ($agentDepartment) {
            $this->info('✅ Utilisateur system (username: system) déjà affecté au département ID ' . $agentDepartment->department_id);
            return $agentDepartment->department_id;
        }

        // Si pas d'affectation active, créer une affectation au département par défaut
        $this->info('📝 Affectation de l\'utilisateur system au département ID ' . $defaultDepartmentId);
        
        // Fermer les autres affectations actives si elles existent
        DB::table('agent_department')
            ->where('agent_id', $systemUser->agent_id)
            ->whereNull('end_date')
            ->update(['end_date' => now()->subDay()->format('Y-m-d')]);

        // Créer la nouvelle affectation
        DB::table('agent_department')->insert([
            'agent_id' => $systemUser->agent_id,
            'department_id' => $defaultDepartmentId,
            'start_date' => now()->format('Y-m-d'),
            'end_date' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->info('✅ Utilisateur system (username: system) affecté au département ID ' . $defaultDepartmentId);
        return $defaultDepartmentId;
    }

    /**
     * S'assurer que l'utilisateur system créé dans cette commande est bien affecté au bon département
     */
    private function ensureSystemUserDepartmentAfterCreation(int $departmentId, array $usersAgents): void
    {
        // Trouver l'utilisateur system dans les usersAgents créés
        $systemUserAgent = null;
        foreach ($usersAgents as $userAgent) {
            if ($userAgent['role_name'] === 'System') {
                $systemUserAgent = $userAgent;
                break;
            }
        }

        if (!$systemUserAgent) {
            // L'utilisateur system n'a pas été créé dans cette commande, c'est OK
            return;
        }

        // Vérifier si l'affectation existe déjà
        $existing = DB::table('agent_department')
            ->where('agent_id', $systemUserAgent['agent_id'])
            ->where('department_id', $departmentId)
            ->whereNull('end_date')
            ->first();

        if (!$existing) {
            // Fermer les autres affectations actives
            DB::table('agent_department')
                ->where('agent_id', $systemUserAgent['agent_id'])
                ->whereNull('end_date')
                ->update(['end_date' => now()->subDay()->format('Y-m-d')]);

            // Créer la nouvelle affectation
            DB::table('agent_department')->insert([
                'agent_id' => $systemUserAgent['agent_id'],
                'department_id' => $departmentId,
                'start_date' => now()->format('Y-m-d'),
                'end_date' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            
            $this->info('✅ Utilisateur system (créé) affecté au département ID ' . $departmentId);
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

    /**
     * Créer des élèves (au moins 7 par classe)
     */
    private function createEleves(int $etablissementId, array $classes): array
    {
        $eleves = [];
        $prenomsMasculins = ['Jean', 'Pierre', 'Paul', 'Marc', 'Luc', 'Thomas', 'Antoine', 'Nicolas', 'David', 'Sébastien', 'Julien', 'Alexandre', 'Maxime', 'Romain', 'Vincent'];
        $prenomsFeminins = ['Marie', 'Sophie', 'Julie', 'Camille', 'Emma', 'Léa', 'Chloé', 'Sarah', 'Laura', 'Manon', 'Clara', 'Émilie', 'Amélie', 'Pauline', 'Céline'];
        $noms = ['Martin', 'Bernard', 'Dubois', 'Thomas', 'Robert', 'Richard', 'Petit', 'Durand', 'Leroy', 'Moreau', 'Simon', 'Laurent', 'Lefebvre', 'Michel', 'Garcia'];

        foreach ($classes as $classe) {
            // Créer au moins 7 élèves par classe (entre 7 et 10)
            $nombreEleves = rand(7, 10);
            
            for ($i = 0; $i < $nombreEleves; $i++) {
                $sexe = rand(0, 1) ? 'M' : 'F';
                $prenoms = $sexe === 'M' ? $prenomsMasculins : $prenomsFeminins;
                $prenom = $prenoms[array_rand($prenoms)];
                $nom = $noms[array_rand($noms)];
                
                // Générer une date de naissance entre 8 et 18 ans
                $age = rand(8, 18);
                $dateNaissance = now()->subYears($age)->subMonths(rand(0, 11))->subDays(rand(0, 28));

                // Vérifier si l'élève existe déjà
                $existing = DB::table('eleves')
                    ->where('nom', $nom)
                    ->where('prenom', $prenom)
                    ->where('date_naissance', $dateNaissance->format('Y-m-d'))
                    ->first();

                if ($existing) {
                    $eleves[] = (array) $existing;
                    continue;
                }

                $eleveId = DB::table('eleves')->insertGetId([
                    'etablissement_id' => $etablissementId,
                    'nom' => $nom,
                    'prenom' => $prenom,
                    'date_naissance' => $dateNaissance->format('Y-m-d'),
                    'lieu_naissance' => 'Brazzaville',
                    'sexe' => $sexe,
                    'statut' => 'actif',
                    'date_inscription' => now()->subMonths(rand(1, 6))->format('Y-m-d'),
                    'email' => strtolower($prenom . '.' . $nom . '@example.com'),
                    'telephone' => '06' . rand(10000000, 99999999),
                    'adresse' => 'Brazzaville, Quartier ' . ['Moungali', 'Bacongo', 'Poto-Poto', 'Makélékélé'][rand(0, 3)],
                    'nom_responsable' => $nom . ' ' . $prenom,
                    'telephone_responsable' => '05' . rand(10000000, 99999999),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $eleve = DB::table('eleves')->where('id', $eleveId)->first();
                $eleves[] = (array) $eleve;
            }
        }

        return $eleves;
    }

    /**
     * Créer des élèves supplémentaires si nécessaire
     */
    private function createElevesManquants(?int $etablissementId, int $nombre): array
    {
        $eleves = [];
        $prenomsMasculins = ['Jean', 'Pierre', 'Paul', 'Marc', 'Luc', 'Thomas', 'Antoine', 'Nicolas', 'David', 'Sébastien', 'Julien', 'Alexandre', 'Maxime', 'Romain', 'Vincent', 'Olivier', 'François', 'Philippe', 'Stéphane', 'Laurent'];
        $prenomsFeminins = ['Marie', 'Sophie', 'Julie', 'Camille', 'Emma', 'Léa', 'Chloé', 'Sarah', 'Laura', 'Manon', 'Clara', 'Émilie', 'Amélie', 'Pauline', 'Céline', 'Audrey', 'Nathalie', 'Isabelle', 'Valérie', 'Sandra'];
        $noms = ['Martin', 'Bernard', 'Dubois', 'Thomas', 'Robert', 'Richard', 'Petit', 'Durand', 'Leroy', 'Moreau', 'Simon', 'Laurent', 'Lefebvre', 'Michel', 'Garcia', 'Dupont', 'Lambert', 'Bonnet', 'François', 'Martinez'];

        for ($i = 0; $i < $nombre; $i++) {
            $sexe = rand(0, 1) ? 'M' : 'F';
            $prenoms = $sexe === 'M' ? $prenomsMasculins : $prenomsFeminins;
            $prenom = $prenoms[array_rand($prenoms)];
            $nom = $noms[array_rand($noms)];
            
            // Générer une date de naissance entre 8 et 18 ans
            $age = rand(8, 18);
            $dateNaissance = now()->subYears($age)->subMonths(rand(0, 11))->subDays(rand(0, 28));

            $eleveId = DB::table('eleves')->insertGetId([
                'etablissement_id' => $etablissementId,
                'nom' => $nom,
                'prenom' => $prenom,
                'date_naissance' => $dateNaissance->format('Y-m-d'),
                'lieu_naissance' => 'Brazzaville',
                'sexe' => $sexe,
                'statut' => 'actif',
                'date_inscription' => now()->subMonths(rand(1, 6))->format('Y-m-d'),
                'email' => strtolower($prenom . '.' . $nom . rand(100, 999) . '@example.com'),
                'telephone' => '06' . rand(10000000, 99999999),
                'adresse' => 'Brazzaville, Quartier ' . ['Moungali', 'Bacongo', 'Poto-Poto', 'Makélékélé'][rand(0, 3)],
                'nom_responsable' => $nom . ' ' . $prenom,
                'telephone_responsable' => '05' . rand(10000000, 99999999),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $eleve = DB::table('eleves')->where('id', $eleveId)->first();
            $eleves[] = (array) $eleve;
        }

        return $eleves;
    }

    /**
     * Créer les inscriptions pour les élèves
     */
    private function createInscriptions(array $eleves, int $anneeScolaireId, int $departmentId, array $classes): array
    {
        $inscriptions = [];
        
        // Récupérer l'année scolaire active
        $anneeScolaire = DB::table('annees_scolaires')
            ->where('id', $anneeScolaireId)
            ->where('department_id', $departmentId)
            ->first();
            
        if (!$anneeScolaire || !$anneeScolaire->status) {
            $this->warn('⚠️  L\'année scolaire ID ' . $anneeScolaireId . ' n\'est pas active. Recherche d\'une année active...');
            
            // Chercher une année scolaire active pour ce département
            $anneeScolaire = DB::table('annees_scolaires')
                ->where('department_id', $departmentId)
                ->where('status', true)
                ->first();
                
            if (!$anneeScolaire) {
                // Si aucune année active, prendre la dernière année créée pour ce département
                $anneeScolaire = DB::table('annees_scolaires')
                    ->where('department_id', $departmentId)
                    ->orderBy('created_at', 'desc')
                    ->first();
                    
                if ($anneeScolaire) {
                    // Activer cette année scolaire
                    DB::table('annees_scolaires')
                        ->where('id', $anneeScolaire->id)
                        ->update(['status' => true, 'updated_at' => now()]);
                    $this->info('✅ Année scolaire "' . $anneeScolaire->libelle . '" activée.');
                }
            }
            
            if ($anneeScolaire) {
                $anneeScolaireId = $anneeScolaire->id;
            } else {
                $this->error('❌ Aucune année scolaire trouvée pour le département ID ' . $departmentId);
                return [];
            }
        }

        // Répartir les élèves dans les classes (au moins 7 par classe)
        $elevesParClasse = [];
        $indexEleve = 0;
        
        // Calculer le nombre minimum d'élèves par classe (7)
        $minElevesParClasse = 7;
        $nombreClasses = count($classes);
        
        // Si on n'a pas assez d'élèves, créer plus d'élèves
        $elevesNecessaires = $minElevesParClasse * $nombreClasses;
        if (count($eleves) < $elevesNecessaires) {
            $this->warn('⚠️  Pas assez d\'élèves créés. Création de ' . ($elevesNecessaires - count($eleves)) . ' élèves supplémentaires...');
            $etablissementId = !empty($eleves) ? ($eleves[0]['etablissement_id'] ?? null) : null;
            $elevesManquants = $this->createElevesManquants($etablissementId, $elevesNecessaires - count($eleves));
            $eleves = array_merge($eleves, $elevesManquants);
        }
        
        foreach ($classes as $classe) {
            $elevesParClasse[$classe['id']] = [];
            // Au moins 7 élèves par classe, jusqu'à 10
            $nombreEleves = min(rand($minElevesParClasse, 10), count($eleves) - $indexEleve);
            for ($i = 0; $i < $nombreEleves && $indexEleve < count($eleves); $i++) {
                $elevesParClasse[$classe['id']][] = $eleves[$indexEleve];
                $indexEleve++;
            }
        }

        // Créer les inscriptions
        foreach ($elevesParClasse as $classeId => $elevesClasse) {
            foreach ($elevesClasse as $eleve) {
                // Vérifier si l'inscription existe déjà
                $existing = DB::table('inscriptions')
                    ->where('eleve_id', $eleve['id'])
                    ->where('annee_scolaire_id', $anneeScolaireId)
                    ->where('classe_id', $classeId)
                    ->first();

                if ($existing) {
                    $inscriptions[] = (array) $existing;
                    continue;
                }

                $montantAPayer = rand(50000, 200000); // Entre 500 et 2000 FCFA
                $montantPaye = rand(0, $montantAPayer);
                $resteAPayer = $montantAPayer - $montantPaye;
                $etatPaiement = $resteAPayer === 0 ? 'paye' : ($montantPaye > 0 ? 'partiellement_paye' : 'en_attente');

                $inscriptionId = DB::table('inscriptions')->insertGetId([
                    'eleve_id' => $eleve['id'],
                    'department_id' => $departmentId,
                    'annee_scolaire_id' => $anneeScolaireId,
                    'classe_id' => $classeId,
                    'date_inscription' => now()->subMonths(rand(1, 6))->format('Y-m-d'),
                    'date_sortie' => null,
                    'statut_inscription' => rand(0, 1) ? 'inscription' : 'reinscription',
                    'montant_a_payer' => $montantAPayer,
                    'montant_paye' => $montantPaye,
                    'reste_a_payer' => $resteAPayer,
                    'etat_paiement' => $etatPaiement,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $inscription = DB::table('inscriptions')->where('id', $inscriptionId)->first();
                $inscriptions[] = (array) $inscription;
            }
        }

        return $inscriptions;
    }

    /**
     * Créer les évaluations (devoir et composition)
     * Crée exactement 6 évaluations : 2 classes, 1 période différente par classe, 2 devoirs + 1 composition par période
     */
    private function createEvaluations(int $departmentId, array $classes, array $matieres, int $anneeScolaireId, array $periodes): array
    {
        $evaluations = [];
        $selectedClasses = [];
        $selectedPeriodes = [];
        
        // Récupérer les enseignants
        $enseignants = DB::table('agents')
            ->where(function ($query) {
                $query->where('type', 'Enseignant')
                    ->orWhereNull('type')
                    ->orWhere('type', 'Autre');
            })
            ->limit(10)
            ->get();

        if ($enseignants->isEmpty()) {
            $this->warn('⚠️  Aucun enseignant trouvé. Création des évaluations sans enseignant.');
        }

        // Sélectionner exactement 2 classes
        $classesSelectionnees = array_slice($classes, 0, 2);
        
        // Sélectionner 2 périodes différentes
        $periodesSelectionnees = array_slice($periodes, 0, 2);
        
        if (count($periodesSelectionnees) < 2) {
            // Si moins de 2 périodes, utiliser la même période pour les deux classes
            $periodesSelectionnees = [$periodes[0] ?? null, $periodes[0] ?? null];
        }

        // Sélectionner la première matière disponible
        $matiereSelectionnee = $matieres[0] ?? null;
        if (!$matiereSelectionnee) {
            $this->warn('⚠️  Aucune matière trouvée. Impossible de créer les évaluations.');
            return [];
        }
        $matiereId = $matiereSelectionnee['id'];
        $matiereLibelle = $matiereSelectionnee['libelle'];

        // Pour chaque classe sélectionnée
        foreach ($classesSelectionnees as $index => $classe) {
            $periode = $periodesSelectionnees[$index];
            
            if (!$periode || !isset($periode['id'])) {
                continue;
            }
            
            $periodeId = $periode['id'];
            $periodeLibelle = $periode['libelle'] ?? 'Période ' . ($index + 1);
            
            // Récupérer les informations de la classe
            $classeData = DB::table('classes')
                ->where('id', $classe['id'])
                ->first();
            
            if (!$classeData) {
                continue;
            }
            
            $selectedClasses[] = [
                'id' => $classe['id'],
                'libelle' => $classeData->libelle ?? 'Classe ' . $classe['id']
            ];
            $selectedPeriodes[] = [
                'id' => $periodeId,
                'libelle' => $periodeLibelle
            ];

            // Sélectionner un enseignant aléatoire
            $enseignant = $enseignants->isNotEmpty() ? $enseignants->random() : null;
            $enseignantId = $enseignant ? $enseignant->id : null;

            // Créer 2 devoirs pour cette classe et période
            for ($i = 1; $i <= 2; $i++) {
                $dateEvaluation = now()->subDays(rand(1, 60));
                
                $existing = DB::table('evaluations')
                    ->where('classe_id', $classe['id'])
                    ->where('matiere_id', $matiereId)
                    ->where('periode_id', $periodeId)
                    ->where('type', 'devoir')
                    ->where('libelle', 'Devoir ' . $i . ' - ' . $matiereLibelle)
                    ->first();

                if ($existing) {
                    $evaluations[] = (array) $existing;
                    continue;
                }

                $evaluationId = DB::table('evaluations')->insertGetId([
                    'department_id' => $departmentId,
                    'classe_id' => $classe['id'],
                    'matiere_id' => $matiereId,
                    'enseignant_id' => $enseignantId,
                    'annee_scolaire_id' => $anneeScolaireId,
                    'periode_id' => $periodeId,
                    'type' => 'devoir',
                    'libelle' => 'Devoir ' . $i . ' - ' . $matiereLibelle,
                    'date_evaluation' => $dateEvaluation->format('Y-m-d'),
                    'note_sur' => 20.00,
                    'actif' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $evaluation = DB::table('evaluations')->where('id', $evaluationId)->first();
                $evaluations[] = (array) $evaluation;
            }

            // Créer 1 composition pour cette classe et période
            $dateComposition = now()->subDays(rand(1, 60));
            
            $existing = DB::table('evaluations')
                ->where('classe_id', $classe['id'])
                ->where('matiere_id', $matiereId)
                ->where('periode_id', $periodeId)
                ->where('type', 'composition')
                ->first();

            if (!$existing) {
                $evaluationId = DB::table('evaluations')->insertGetId([
                    'department_id' => $departmentId,
                    'classe_id' => $classe['id'],
                    'matiere_id' => $matiereId,
                    'enseignant_id' => $enseignantId,
                    'annee_scolaire_id' => $anneeScolaireId,
                    'periode_id' => $periodeId,
                    'type' => 'composition',
                    'libelle' => 'Composition - ' . $matiereLibelle,
                    'date_evaluation' => $dateComposition->format('Y-m-d'),
                    'note_sur' => 20.00,
                    'actif' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $evaluation = DB::table('evaluations')->where('id', $evaluationId)->first();
                $evaluations[] = (array) $evaluation;
            } else {
                $evaluations[] = (array) $existing;
            }
        }

        // Stocker les informations pour l'affichage final
        $this->selectedClassesForDemo = $selectedClasses;
        $this->selectedPeriodesForDemo = $selectedPeriodes;
        $this->selectedMatiereForDemo = $matiereLibelle;

        return $evaluations;
    }

    /**
     * Créer les notes pour les évaluations
     */
    private function createNotes(array $evaluations, array $eleves): int
    {
        $notesCount = 0;

        foreach ($evaluations as $evaluation) {
            // Récupérer les élèves de la classe de cette évaluation
            $classeId = $evaluation['classe_id'];
            $anneeScolaireId = $evaluation['annee_scolaire_id'] ?? null;
            
            // Récupérer les inscriptions actives pour cette classe et cette année scolaire
            $query = DB::table('inscriptions')
                ->where('classe_id', $classeId)
                ->whereNull('date_sortie')
                ->whereIn('statut_inscription', ['inscription', 'reinscription']);
            
            if ($anneeScolaireId) {
                $query->where('annee_scolaire_id', $anneeScolaireId);
            }
            
            $inscriptions = $query->pluck('eleve_id')->toArray();

            if (empty($inscriptions)) {
                continue;
            }

            // Pour chaque élève inscrit dans cette classe
            foreach ($inscriptions as $eleveId) {
                // Vérifier si la note existe déjà
                $existing = DB::table('notes_evaluations')
                    ->where('evaluation_id', $evaluation['id'])
                    ->where('eleve_id', $eleveId)
                    ->first();

                if ($existing) {
                    continue;
                }

                // Générer une note aléatoire (pour une démo, notes réalistes avec distribution variée)
                // Probabilité : 5% absence, 95% note entre 6 et 20
                // Distribution : 10% entre 6-9, 15% entre 9-10, 20% entre 10-12, 25% entre 12-14, 20% entre 14-16, 7% entre 16-18, 2% entre 18-20
                $absence = rand(1, 100) <= 5;
                
                if ($absence) {
                    $note = null;
                    $justifiee = rand(1, 100) <= 30; // 30% des absences sont justifiées
                } else {
                    $rand = rand(1, 100);
                    if ($rand <= 10) {
                        // 10% : notes entre 6 et 9 (notes faibles)
                        $note = round(rand(600, 900) / 100, 2);
                    } elseif ($rand <= 25) {
                        // 15% : notes entre 9 et 10 (notes passables)
                        $note = round(rand(900, 1000) / 100, 2);
                    } elseif ($rand <= 45) {
                        // 20% : notes entre 10 et 12
                        $note = round(rand(1000, 1200) / 100, 2);
                    } elseif ($rand <= 70) {
                        // 25% : notes entre 12 et 14
                        $note = round(rand(1200, 1400) / 100, 2);
                    } elseif ($rand <= 90) {
                        // 20% : notes entre 14 et 16
                        $note = round(rand(1400, 1600) / 100, 2);
                    } elseif ($rand <= 97) {
                        // 7% : notes entre 16 et 18
                        $note = round(rand(1600, 1800) / 100, 2);
                    } else {
                        // 3% : notes entre 18 et 20
                        $note = round(rand(1800, 2000) / 100, 2);
                    }
                    $justifiee = false;
                }

                DB::table('notes_evaluations')->insert([
                    'evaluation_id' => $evaluation['id'],
                    'eleve_id' => $eleveId,
                    'note' => $note,
                    'absence' => $absence,
                    'justifiee' => $justifiee,
                    'observation' => $absence ? ($justifiee ? 'Absence justifiée' : 'Absence non justifiée') : null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $notesCount++;
            }
        }

        return $notesCount;
    }
}

