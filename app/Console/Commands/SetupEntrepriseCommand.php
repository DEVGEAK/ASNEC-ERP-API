<?php

namespace App\Console\Commands;

use Asnec\Tenants\App\Models\Tenant;
use Asnec\Tenants\App\Services\TenantManager;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Carbon\Carbon;
use Asnec\Referentiels\database\seeders\PermissionSeeder;
use Asnec\Referentiels\database\seeders\ModuleSeeder;
use Asnec\Referentiels\App\Models\Role;
use Asnec\Referentiels\App\Models\Permission;
use Asnec\Comptabilite\App\Models\JournalComptable;
use Asnec\Comptabilite\App\Models\PlanComptableInstance;
use Asnec\Comptabilite\App\Models\CategoriePlanComptable;
use Asnec\Comptabilite\App\Models\VersionPlanComptable;
use Asnec\Comptabilite\App\Models\TypeTaxe;
use Asnec\Comptabilite\App\Models\Taxe;
use Asnec\Comptabilite\App\Models\MoyenPaiement;
use Asnec\Comptabilite\Data\PlanComptableOhadaClasse1Data;
use Asnec\Comptabilite\Data\PlanComptableOhadaClasse2Data;
use Asnec\Comptabilite\Data\PlanComptableOhadaClasse3Data;
use Asnec\Comptabilite\Data\PlanComptableOhadaClasse4Data;
use Asnec\Comptabilite\Data\PlanComptableOhadaClasse5Data;
use Asnec\Comptabilite\Data\PlanComptableOhadaClasse6Data;
use Asnec\Comptabilite\Data\PlanComptableOhadaClasse7Data;
use Asnec\Comptabilite\Data\PlanComptableOhadaClasse8Data;
use Asnec\Referentiels\App\Models\CategoriePrestation;
use Asnec\Referentiels\App\Models\Prestation;
use Asnec\Crm\App\Models\CategorieOpportunite;

class SetupEntrepriseCommand extends Command
{
    /** Tenant courant (défini dans la boucle multi-tenant) */
    private ?Tenant $currentTenant = null;

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'setup:entreprise
                            {--tenant= : Slug(s) du/des tenant(s), séparés par des virgules}
                            {--all    : Exécuter sur tous les tenants actifs}
                            {--force  : Force l\'exécution sans confirmation}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Configure une entreprise complète : génère les permissions, crée les rôles, une entreprise, un département et des utilisateurs pour chaque rôle';

    /**
     * Execute the console command.
     */
    public function handle(TenantManager $tenantManager)
    {
        $this->info('');
        $this->info('╔══════════════════════════════════════════════════════════════╗');
        $this->info('║        🏭  CONFIGURATION ENTREPRISE COMPLÈTE                 ║');
        $this->info('╚══════════════════════════════════════════════════════════════╝');
        $this->info('');

        $this->warn('⚠️  ATTENTION : Cette commande va créer des données dans votre base de données.');
        $this->info('');
        $this->info('📋 Données qui seront créées :');
        $this->info('   • Modules (si ils n\'existent pas)');
        $this->info('   • Permissions (si elles n\'existent pas)');
        $this->info('   • 7 rôles : Commercial, System, Admin-Entreprise, Logisticien, Admin-Comptable, Vendeur, Comptable');
        $this->info('   • 10 secteurs d\'activité');
        $this->info('   • 10 sources de leads');
        $this->info('   • 3 catégories d\'opportunité (Nouveau client, Upsell, Renouvellement)');
        $this->info('   • 10 pays avec 20 villes (2 villes par pays)');
        $this->info('   • 1 entreprise');
        $this->info('   • 1 département (lié à l\'entreprise)');
        $this->info('   • Plan comptable complet (7 classes avec comptes détaillés)');
        $this->info('   • 2 types de taxes (TVA, CA)');
        $this->info('   • 4 taxes (TVA-18, TVA-0, TVA-10, CA 5)');
        $this->info('   • 13 journaux comptables (VE, AC, BQ, CA, OD, STJ, PA, IMMO, BNK, BQ1, BQ2, CB, EX)');
        $this->info('   • 5 moyens de paiement (Espèces, Chèque, Virement, Carte bancaire, Mobile Money)');
        $this->info('   • 4 conditions de règlement (À la réception, Dans les 30 jours, Dans les 60 jours, Après service livré)');
        $this->info('   • 3 catégories de prestations (liées aux taxes TVA-18, TVA-10, TVA-0)');
        $this->info('   • 12 prestations (4 par catégorie : 2 ARTICLE + 2 SERVICE)');
        $this->info('   • 6 articles (2 par catégorie)');
        $this->info('   • 6 services (2 par catégorie)');
        $this->info('   • 7 utilisateurs (1 par rôle)');
        $this->info('   • 7 agents (1 par utilisateur)');
        $this->info('   • Affectations dans agent_department');
        $this->info('');

        // Vérifier si l'option --force est passée
        if (!$this->option('force')) {
            if (!$this->confirm('Voulez-vous continuer ?', false)) {
                $this->warn('❌ Opération annulée par l\'utilisateur.');
                return 0;
            }
        }

        $tenants = $this->resolveTenants();

        // Mode direct (sans option tenant) : connexion courante
        if ($tenants === null) {
            return $this->executeSetup();
        }

        if ($tenants->isEmpty()) {
            $this->error('Aucun tenant trouvé.');
            return 1;
        }

        $success = 0;
        $failed  = 0;

        foreach ($tenants as $tenant) {
            $this->info('');
            $this->line("  <info>▶</info>  [{$tenant->slug}] {$tenant->name}");
            try {
                $this->currentTenant = $tenant;
                $tenantManager->setTenant($tenant);
                $result = $this->executeSetup();
                $result === 0 ? $success++ : $failed++;
            } catch (\Throwable $e) {
                $this->error("  [{$tenant->slug}] ERREUR : " . $e->getMessage());
                $failed++;
            } finally {
                $tenantManager->switchToMaster();
            }
        }

        $this->newLine();
        $this->info("Résultat : {$success} succès, {$failed} erreur(s).");
        return $failed > 0 ? 1 : 0;
    }

    private function executeSetup(): int
    {
        $this->info('');
        $this->info('🚀 Démarrage de la configuration...');
        $this->info('');

        try {
            // 0. Générer les modules (nécessaires pour les permissions)
            $this->info('📦 Génération des modules...');
            $this->generateModules();
            $this->info('✅ Modules générés');

            // 1. Générer les permissions
            $this->info('🔐 Génération des permissions...');
            $this->generatePermissions();
            $this->info('✅ Permissions générées');

            // 2. Créer les rôles
            $this->info('👥 Création des rôles...');
            $roles = $this->createRoles();
            $this->info('✅ ' . count($roles) . ' rôles créés');

            // 3. Assigner les permissions aux rôles
            $this->info('🔗 Assignment des permissions aux rôles...');
            $this->assignPermissionsToRoles($roles);
            $this->info('✅ Permissions assignées aux rôles');

            // 4. Créer une entreprise
            $this->info('🏢 Création de l\'entreprise...');
            $entrepriseId = $this->createEntreprise();
            $this->info('✅ Entreprise créée (ID: ' . $entrepriseId . ')');

            // 5. Créer les secteurs d'activité
            $this->info('🏭 Création des secteurs d\'activité...');
            $secteursCount = $this->createSecteursActivite();
            $this->info('✅ ' . $secteursCount . ' secteurs d\'activité créés');

            // 5.1. Créer les sources de leads
            $this->info('📊 Création des sources de leads...');
            $sourcesCount = $this->createSourcesLeads();
            $this->info('✅ ' . $sourcesCount . ' sources de leads créées');

            // 5.2. Créer les catégories d'opportunité
            $this->info('🎯 Création des catégories d\'opportunité...');
            $categoriesOppCount = $this->createCategoriesOpportunite();
            $this->info('✅ ' . $categoriesOppCount . ' catégories d\'opportunité créées');

            // 6. Créer les pays et villes
            $this->info('🌍 Création des pays et villes...');
            $paysVillesCount = $this->createPaysEtVilles();
            $this->info('✅ ' . $paysVillesCount['pays'] . ' pays et ' . $paysVillesCount['villes'] . ' villes créés');

            // 7. Créer un département
            $this->info('🏛️  Création du département...');
            $departmentId = $this->createDepartment($entrepriseId);
            $this->info('✅ Département créé (ID: ' . $departmentId . ')');

            // 8. Créer les utilisateurs et agents
            $this->info('👤 Création des utilisateurs et agents...');
            $usersAgents = $this->createUsersAndAgents($roles);
            $this->info('✅ ' . count($usersAgents) . ' utilisateurs et agents créés');

            // 9. Assigner les rôles aux utilisateurs
            $this->info('🎭 Assignment des rôles aux utilisateurs...');
            $this->assignRolesToUsers($usersAgents);
            $this->info('✅ Rôles assignés aux utilisateurs');

            // 10. Créer le plan comptable complet (après création des utilisateurs pour created_by)
            $this->info('📚 Création du plan comptable complet...');
            $planComptableCount = $this->createPlanComptableComplet();
            $this->info('✅ Plan comptable créé (' . $planComptableCount . ' comptes)');

            // 7.1. Créer les types de taxes et taxes (après plan comptable pour les comptes TVA)
            $this->info('💰 Création des types de taxes et taxes...');
            $taxesCount = $this->createTypesTaxesEtTaxes($entrepriseId);
            $this->info('✅ Types de taxes et taxes créés (' . $taxesCount . ' taxes)');

            // 7.2. Créer les journaux comptables
            $this->info('📔 Création des journaux comptables...');
            $journauxCount = $this->createJournauxComptables($entrepriseId);
            $this->info('✅ ' . $journauxCount . ' journaux comptables créés');

            // 7.3. Créer les moyens de paiement
            $this->info('💳 Création des moyens de paiement...');
            $moyensPaiementCount = $this->createMoyensPaiement($entrepriseId);
            $this->info('✅ ' . $moyensPaiementCount . ' moyens de paiement créés');

            // 7.4. Créer les conditions de règlement
            $this->info('📋 Création des conditions de règlement...');
            $conditionsCount = $this->createConditionsReglement();
            $this->info('✅ ' . $conditionsCount . ' conditions de règlement créées');

            // 11. Créer les catégories de prestations, prestations, articles et services (après plan comptable pour les comptes)
            $this->info('📦 Création des catégories de prestations, prestations, articles et services...');
            $prestationsCount = $this->createCategoriesPrestationsEtPrestations($entrepriseId);
            $this->info('✅ Catégories de prestations, prestations, articles et services créés (' . $prestationsCount . ' prestations)');

            // 10. Affecter les agents au département
            $this->info('🔗 Affectation des agents au département...');
            $this->assignAgentsToDepartment($usersAgents, $departmentId);
            $this->info('✅ Agents affectés au département');

            $this->info('');
            $this->newLine();
            $this->info('╔══════════════════════════════════════════════════════════════╗');
            $this->info('║             ✅  CONFIGURATION RÉUSSIE !                      ║');
            $this->info('╚══════════════════════════════════════════════════════════════╝');
            $this->info('');
            $this->info('💡 Configuration de l\'entreprise terminée avec succès.');
            $this->info('   Tous les utilisateurs ont le mot de passe : password');
            $this->info('');

            // Afficher un résumé
            $this->displaySummary($entrepriseId, $departmentId, $usersAgents);

            return 0;
        } catch (\Exception $e) {
            $this->error('');
            $this->error('❌ Une erreur est survenue lors de la configuration :');
            $this->error('   ' . $e->getMessage());
            $this->error('');
            $this->error('📍 Fichier : ' . $e->getFile());
            $this->error('📍 Ligne : ' . $e->getLine());
            $this->error('');

            if ($this->getOutput()->isVerbose()) {
                $this->error('Stack trace :');
                $this->error($e->getTraceAsString());
            }

            return 1;
        }
    }

    private function resolveTenants(): ?\Illuminate\Support\Collection
    {
        if ($this->option('all')) {
            return Tenant::where('status', 'active')->get();
        }

        $slugs = $this->option('tenant');
        if (!$slugs) {
            return null; // pas d'option tenant → connexion courante
        }

        $slugList = array_map('trim', explode(',', $slugs));
        $tenants  = Tenant::whereIn('slug', $slugList)->get();

        foreach ($slugList as $slug) {
            if (!$tenants->firstWhere('slug', $slug)) {
                $this->warn("Tenant introuvable : {$slug}");
            }
        }

        return $tenants;
    }

    /**
     * Générer les modules
     */
    private function generateModules(): void
    {
        // Vérifier si les modules existent déjà
        $moduleCount = DB::table('modules')->count();
        if ($moduleCount > 0) {
            $this->warn('   ⚠️  Des modules existent déjà. Passage...');
            return;
        }

        // Générer les modules via le seeder
        $moduleSeeder = new ModuleSeeder();
        $moduleSeeder->run();
    }

    /**
     * Générer les permissions
     */
    private function generatePermissions(): void
    {
        // Vérifier si les permissions existent déjà
        $permissionCount = DB::table('permissions')->count();
        if ($permissionCount > 0) {
            $this->warn('   ⚠️  Des permissions existent déjà. Passage...');
            return;
        }

        // Vérifier que les modules nécessaires existent
        $module9 = DB::table('modules')->where('id', 9)->orWhere('code_module_sys', 'USR001')->first();
        $module16 = DB::table('modules')->where('id', 16)->orWhere('code_module_sys', 'ADM001')->first();
        
        if (!$module9 || !$module16) {
            $this->warn('   ⚠️  Les modules nécessaires n\'existent pas. Création des modules...');
            $this->generateModules();
            // Récupérer les modules après création
            $module9 = DB::table('modules')->where('code_module_sys', 'USR001')->first();
            $module16 = DB::table('modules')->where('code_module_sys', 'ADM001')->first();
        }

        // Récupérer les IDs des modules
        $module9Id = $module9->id;
        $module16Id = $module16->id;

        // Données des permissions (du PermissionSeeder) avec mapping des positions
        // Les commentaires indiquent la position dans le tableau original (1-indexed)
        $donneesSansParent = [
            // Position 1
            ["name" => "Gestion des groupes", "slug" => "menu-group", "status" => 1, "parent" => null, "module_id" => $module9Id, "code_permission_sys" => "USR-GRP-MENU", "original_index" => 1],
            // Position 7
            ["name" => "Gestion des utilisateurs", "slug" => "menu-user", "status" => 1, "parent" => null, "module_id" => $module9Id, "code_permission_sys" => "USR-USER-MENU", "original_index" => 7],
            // Position 13
            ["name" => "Gestion des rôles", "slug" => "menu-role", "status" => 1, "parent" => null, "module_id" => $module9Id, "code_permission_sys" => "USR-ROLE-MENU", "original_index" => 13],
            // Position 19
            ["name" => "Gestion des permissions", "slug" => "menu-permission", "status" => 1, "parent" => null, "module_id" => $module9Id, "code_permission_sys" => "USR-PERM-MENU", "original_index" => 19],
            // Position 21
            ["name" => "Permissions Admin", "slug" => "menu-admin", "status" => 1, "parent" => null, "module_id" => $module16Id, "code_permission_sys" => "GEN-DASH-ADM", "original_index" => 21],
        ];

        // Données des permissions avec parent (mapping vers les positions originales)
        $donneesAvecParent = [
            // Parent = 1 (Gestion des groupes)
            ["name" => "Liste des groupes", "slug" => "list-group", "status" => 1, "parent_index" => 1, "module_id" => $module9Id, "code_permission_sys" => "USR-GRP-LIST"],
            ["name" => "Ajout des groupes", "slug" => "create-group", "status" => 1, "parent_index" => 1, "module_id" => $module9Id, "code_permission_sys" => "USR-GRP-CREATE"],
            ["name" => "Modification des groupes", "slug" => "update-group", "status" => 1, "parent_index" => 1, "module_id" => $module9Id, "code_permission_sys" => "USR-GRP-UPDATE"],
            ["name" => "Suppression des groupes", "slug" => "delete-group", "status" => 1, "parent_index" => 1, "module_id" => $module9Id, "code_permission_sys" => "USR-GRP-DELETE"],
            ["name" => "Affichage des groupes", "slug" => "show-group", "status" => 1, "parent_index" => 1, "module_id" => $module9Id, "code_permission_sys" => "USR-GRP-SHOW"],

            // Parent = 7 (Gestion des utilisateurs)
            ["name" => "Liste des utilisateurs", "slug" => "list-user", "status" => 1, "parent_index" => 7, "module_id" => $module9Id, "code_permission_sys" => "USR-USER-LIST"],
            ["name" => "Ajout des utilisateurs", "slug" => "create-user", "status" => 1, "parent_index" => 7, "module_id" => $module9Id, "code_permission_sys" => "USR-USER-CREATE"],
            ["name" => "Modification des utilisateurs", "slug" => "update-user", "status" => 1, "parent_index" => 7, "module_id" => $module9Id, "code_permission_sys" => "USR-USER-UPDATE"],
            ["name" => "Suppression des utilisateurs", "slug" => "delete-user", "status" => 1, "parent_index" => 7, "module_id" => $module9Id, "code_permission_sys" => "USR-USER-DELETE"],
            ["name" => "Affichage des utilisateurs", "slug" => "show-user", "status" => 1, "parent_index" => 7, "module_id" => $module9Id, "code_permission_sys" => "USR-USER-SHOW"],

            // Parent = 13 (Gestion des rôles)
            ["name" => "Liste des rôles", "slug" => "list-role", "status" => 1, "parent_index" => 13, "module_id" => $module9Id, "code_permission_sys" => "USR-ROLE-LIST"],
            ["name" => "Ajout des rôles", "slug" => "create-role", "status" => 1, "parent_index" => 13, "module_id" => $module9Id, "code_permission_sys" => "USR-ROLE-CREATE"],
            ["name" => "Modification des rôles", "slug" => "update-role", "status" => 1, "parent_index" => 13, "module_id" => $module9Id, "code_permission_sys" => "USR-ROLE-UPDATE"],
            ["name" => "Suppression des rôles", "slug" => "delete-role", "status" => 1, "parent_index" => 13, "module_id" => $module9Id, "code_permission_sys" => "USR-ROLE-DELETE"],
            ["name" => "Affichage des rôles", "slug" => "show-role", "status" => 1, "parent_index" => 13, "module_id" => $module9Id, "code_permission_sys" => "USR-ROLE-SHOW"],

            // Parent = 19 (Gestion des permissions)
            ["name" => "Liste des permissions", "slug" => "list-permission", "status" => 1, "parent_index" => 19, "module_id" => $module9Id, "code_permission_sys" => "USR-PERM-LIST"],

            // Parent = 21 (Permissions Admin)
            ["name" => "Dashboard SIC", "slug" => "dash-sic", "status" => 1, "parent_index" => 21, "module_id" => $module16Id, "code_permission_sys" => "GEN-DASH-SIC"],
            ["name" => "Administration système", "slug" => "admin-system", "status" => 1, "parent_index" => 21, "module_id" => $module16Id, "code_permission_sys" => "ADM-SYS"],
            ["name" => "Administration référentiel", "slug" => "admin-referentiel", "status" => 1, "parent_index" => 21, "module_id" => $module16Id, "code_permission_sys" => "ADM-REF"],
        ];

        // Première passe : créer toutes les permissions sans parent
        $permissionsMap = []; // Map original_index => real_id
        foreach ($donneesSansParent as $donnee) {
            $originalIndex = $donnee['original_index'];
            unset($donnee['original_index']); // Retirer l'index avant création
            $permission = Permission::create($donnee);
            $permissionsMap[$originalIndex] = $permission->id;
        }

        // Deuxième passe : créer les permissions avec parent en utilisant les IDs réels
        foreach ($donneesAvecParent as $donnee) {
            $parentIndex = $donnee['parent_index'];
            $donnee['parent'] = $permissionsMap[$parentIndex];
            unset($donnee['parent_index']); // Retirer l'index avant création
            Permission::create($donnee);
        }
    }

    /**
     * Créer les rôles
     */
    private function createRoles(): array
    {
        $rolesData = [
            ['name' => 'Commercial', 'description' => 'Responsable Commercial', 'code_role_sys' => 'COM-RES'],
            ['name' => 'System', 'description' => 'Administrateur Système', 'code_role_sys' => 'SYS-ADM'],
            ['name' => 'Admin-Entreprise', 'description' => 'Administrateur Entreprise', 'code_role_sys' => 'ADM-ENT'],
            ['name' => 'Logisticien', 'description' => 'Responsable Logistique', 'code_role_sys' => 'LOG-RES'],
            ['name' => 'Admin-Comptable', 'description' => 'Administrateur Comptable', 'code_role_sys' => 'ADM-CPT'],
            ['name' => 'Vendeur', 'description' => 'Vendeur', 'code_role_sys' => 'VEN-RES'],
            ['name' => 'Comptable', 'description' => 'Comptable', 'code_role_sys' => 'CPT-RES'],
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

        // Admin-Entreprise : permissions d'administration
        if (isset($roles['Admin-Entreprise'])) {
            $adminPermissions = Permission::whereIn('slug', [
                'menu-group', 'list-group', 'create-group', 'update-group', 'delete-group', 'show-group',
                'menu-user', 'list-user', 'create-user', 'update-user', 'delete-user', 'show-user',
                'menu-role', 'list-role', 'create-role', 'update-role', 'delete-role', 'show-role',
                'menu-permission', 'list-permission',
                'menu-admin', 'dash-sic', 'admin-system', 'admin-referentiel'
            ])->pluck('id');
            $roles['Admin-Entreprise']->permissions()->sync($adminPermissions);
        }

        // Commercial : permissions commerciales (à adapter selon vos besoins)
        if (isset($roles['Commercial'])) {
            $commercialPermissions = Permission::whereIn('slug', [
                'menu-user', 'list-user', 'show-user',
                'menu-admin', 'dash-sic'
            ])->pluck('id');
            $roles['Commercial']->permissions()->sync($commercialPermissions);
        }

        // Logisticien : permissions logistiques (à adapter selon vos besoins)
        if (isset($roles['Logisticien'])) {
            $logisticienPermissions = Permission::whereIn('slug', [
                'menu-user', 'list-user', 'show-user',
                'menu-admin', 'dash-sic'
            ])->pluck('id');
            $roles['Logisticien']->permissions()->sync($logisticienPermissions);
        }

        // Admin-Comptable : permissions comptables
        if (isset($roles['Admin-Comptable'])) {
            $comptablePermissions = Permission::whereIn('slug', [
                'menu-user', 'list-user', 'create-user', 'update-user', 'show-user',
                'menu-admin', 'dash-sic', 'admin-referentiel'
            ])->pluck('id');
            $roles['Admin-Comptable']->permissions()->sync($comptablePermissions);
        }

        // Vendeur : permissions de vente (à adapter selon vos besoins)
        if (isset($roles['Vendeur'])) {
            $vendeurPermissions = Permission::whereIn('slug', [
                'menu-user', 'list-user', 'show-user',
                'menu-admin', 'dash-sic'
            ])->pluck('id');
            $roles['Vendeur']->permissions()->sync($vendeurPermissions);
        }

        // Comptable : permissions comptables de base
        if (isset($roles['Comptable'])) {
            $comptablePermissions = Permission::whereIn('slug', [
                'menu-user', 'list-user', 'show-user',
                'menu-admin', 'dash-sic'
            ])->pluck('id');
            $roles['Comptable']->permissions()->sync($comptablePermissions);
        }
    }

    /**
     * Créer une entreprise
     */
    private function createEntreprise(): int
    {
        // Vérifier si une entreprise existe déjà
        $existingEntreprise = DB::table('entreprises')->where('identifiant', 'ENT-SETUP-001')->first();
        if ($existingEntreprise) {
            $this->warn('   ⚠️  L\'entreprise existe déjà. Utilisation de l\'existant (ID: ' . $existingEntreprise->id . ').');
            return $existingEntreprise->id;
        }

        // Récupérer un statut juridique et un secteur d'activité par défaut
        $statutJuridique = DB::table('statuts_juridiques')->first();
        $secteurActivite = DB::table('secteur_activites_tiers')->first();

        $nomEntreprise = $this->currentTenant?->name ?? 'Mon Entreprise';

        $entrepriseData = [
            'identifiant' => 'ENT-SETUP-001',
            'nom_commercial' => $nomEntreprise,
            'raison_sociale' => $nomEntreprise,
            'numero_registre_commerce' => 'RC-SETUP-001',
            'numero_identification_fiscale' => 'NIF-SETUP-001',
            'numero_tva' => 'TVA-SETUP-001',
            'capital_social' => 10000000,
            'statut_juridique_id' => $statutJuridique ? $statutJuridique->id : null,
            'debut_exercice_fiscal' => '01-01',
            'fin_exercice_fiscal' => '12-31',
            'duree_exercice_mois' => 12,
            'secteur_activite_id' => $secteurActivite ? $secteurActivite->id : null,
            'regime_fiscal' => 'Réel Normal',
            'assujetti_tva' => true,
            'actif' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ];

        // Ajouter les infos de contact du tenant si disponibles
        if ($this->currentTenant?->email && Schema::hasColumn('entreprises', 'email')) {
            $entrepriseData['email'] = $this->currentTenant->email;
        }
        if ($this->currentTenant?->phone && Schema::hasColumn('entreprises', 'telephone1')) {
            $entrepriseData['telephone1'] = $this->currentTenant->phone;
        }
        if ($this->currentTenant?->website && Schema::hasColumn('entreprises', 'site_web')) {
            $entrepriseData['site_web'] = $this->currentTenant->website;
        }

        // Ajouter la colonne devise si elle existe
        if (Schema::hasColumn('entreprises', 'devise')) {
            $entrepriseData['devise'] = 'XAF';
        }

        // Ajouter la colonne assujetti_taxe_ca si elle existe
        if (Schema::hasColumn('entreprises', 'assujetti_taxe_ca')) {
            $entrepriseData['assujetti_taxe_ca'] = false;
        }

        $entrepriseId = DB::table('entreprises')->insertGetId($entrepriseData);

        return $entrepriseId;
    }

    /**
     * Créer les secteurs d'activité
     */
    private function createSecteursActivite(): int
    {
        // Récupérer le premier utilisateur pour created_by
        $user = DB::table('users')->first();
        $userId = $user ? $user->id : null;

        // Données des secteurs d'activité
        $secteursData = [
            [
                'name' => 'Agriculture et agro-industrie',
                'code' => 'AGR',
                'description' => 'Secteur de l\'agriculture et de l\'agro-industrie'
            ],
            [
                'name' => 'Commerce (gros et détail)',
                'code' => 'COM',
                'description' => 'Commerce de gros et de détail'
            ],
            [
                'name' => 'Industrie manufacturière',
                'code' => 'IND',
                'description' => 'Industrie manufacturière et transformation'
            ],
            [
                'name' => 'Bâtiment et travaux publics (BTP)',
                'code' => 'BTP',
                'description' => 'Bâtiment et travaux publics'
            ],
            [
                'name' => 'Transports et logistique',
                'code' => 'TRANS',
                'description' => 'Transports et services logistiques'
            ],
            [
                'name' => 'Télécommunications et technologies de l\'information (TIC)',
                'code' => 'TIC',
                'description' => 'Télécommunications et technologies de l\'information'
            ],
            [
                'name' => 'Banque, finance et assurances',
                'code' => 'FIN',
                'description' => 'Banque, finance et assurances'
            ],
            [
                'name' => 'Santé et services médicaux',
                'code' => 'SANTE',
                'description' => 'Santé et services médicaux'
            ],
            [
                'name' => 'Éducation et formation',
                'code' => 'EDUC',
                'description' => 'Éducation et formation'
            ],
            [
                'name' => 'Tourisme, hôtellerie et restauration',
                'code' => 'TOUR',
                'description' => 'Tourisme, hôtellerie et restauration'
            ],
        ];

        $createdCount = 0;
        $secteurIndex = 1;

        foreach ($secteursData as $secteur) {
            // Vérifier si le secteur existe déjà
            $existingSecteur = DB::table('secteur_activites_tiers')
                ->where('code_secteur_activite_tiers', $secteur['code'])
                ->orWhere('name', $secteur['name'])
                ->first();

            if ($existingSecteur) {
                $this->warn('   ⚠️  Le secteur "' . $secteur['name'] . '" existe déjà. Passage...');
                continue;
            }

            // Créer le secteur d'activité
            DB::table('secteur_activites_tiers')->insert([
                'code_secteur_activite_tiers_sys' => 'SECT-SETUP-' . str_pad($secteurIndex, 3, '0', STR_PAD_LEFT),
                'code_secteur_activite_tiers' => $secteur['code'],
                'name' => $secteur['name'],
                'slug' => Str::slug($secteur['name']),
                'description' => $secteur['description'],
                'status' => true,
                'created_by' => $userId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $createdCount++;
            $secteurIndex++;
        }

        return $createdCount;
    }

    /**
     * Créer les sources de leads
     */
    private function createSourcesLeads(): int
    {
        // Récupérer le premier utilisateur pour created_by
        $user = DB::table('users')->first();
        $userId = $user ? $user->id : null;

        // Données des sources de leads
        $sourcesData = [
            [
                'name' => 'Facebook Ads',
                'code' => 'FB-ADS',
                'description' => 'Leads générés via les publicités Facebook'
            ],
            [
                'name' => 'Instagram Ads',
                'code' => 'IG-ADS',
                'description' => 'Leads générés via les publicités Instagram'
            ],
            [
                'name' => 'YouTube Ads',
                'code' => 'YT-ADS',
                'description' => 'Leads générés via les publicités YouTube'
            ],
            [
                'name' => 'Réseaux sociaux organiques',
                'code' => 'SOC-ORG',
                'description' => 'Leads générés via les réseaux sociaux (publications organiques)'
            ],
            [
                'name' => 'Campagnes Emailing',
                'code' => 'EMAIL',
                'description' => 'Leads générés via les campagnes email'
            ],
            [
                'name' => 'Google Ads',
                'code' => 'GOOGLE-ADS',
                'description' => 'Leads générés via Google Ads'
            ],
            [
                'name' => 'SEO / Trafic organique',
                'code' => 'SEO',
                'description' => 'Leads générés via le référencement naturel et le trafic organique'
            ],
            [
                'name' => 'Webinaires / Événements en ligne',
                'code' => 'WEBINAR',
                'description' => 'Leads générés via les webinaires et événements en ligne'
            ],
            [
                'name' => 'Partenariats / Réseaux de référence',
                'code' => 'PART',
                'description' => 'Leads générés via les partenariats et réseaux de référence'
            ],
            [
                'name' => 'Landing Pages / Formulaires de capture',
                'code' => 'LP',
                'description' => 'Leads générés via les landing pages et formulaires de capture'
            ],
        ];

        $createdCount = 0;
        $sourceIndex = 1;

        foreach ($sourcesData as $source) {
            // Vérifier si la source existe déjà
            $existingSource = DB::table('source_leads')
                ->where('code_source_lead', $source['code'])
                ->orWhere('name', $source['name'])
                ->first();

            if ($existingSource) {
                $this->warn('   ⚠️  La source "' . $source['name'] . '" existe déjà. Passage...');
                continue;
            }

            // Créer la source de lead
            DB::table('source_leads')->insert([
                'code_source_lead_sys' => 'SRC-SETUP-' . str_pad($sourceIndex, 3, '0', STR_PAD_LEFT),
                'code_source_lead' => $source['code'],
                'name' => $source['name'],
                'slug' => Str::slug($source['name']),
                'description' => $source['description'],
                'status' => true,
                'created_by' => $userId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $createdCount++;
            $sourceIndex++;
        }

        return $createdCount;
    }

    /**
     * Créer les catégories d'opportunité de base
     */
    private function createCategoriesOpportunite(): int
    {
        $categories = [
            [
                'name'        => 'Nouveau client',
                'description' => 'Opportunité avec un prospect qui n\'a jamais été client',
            ],
            [
                'name'        => 'Upsell',
                'description' => 'Opportunité de montée en gamme avec un client existant',
            ],
            [
                'name'        => 'Renouvellement',
                'description' => 'Renouvellement d\'un contrat ou d\'un abonnement existant',
            ],
        ];

        $createdCount = 0;

        foreach ($categories as $data) {
            $exists = DB::table('categorie_opportunite')
                ->where('name', $data['name'])
                ->whereNull('deleted_at')
                ->exists();

            if (!$exists) {
                CategorieOpportunite::create([
                    'name'        => $data['name'],
                    'description' => $data['description'],
                    'actif'       => true,
                ]);
                $createdCount++;
            }
        }

        return $createdCount;
    }

    /**
     * Créer les pays et villes
     */
    private function createPaysEtVilles(): array
    {
        // Récupérer le premier utilisateur pour created_by
        $user = DB::table('users')->first();
        $userId = $user ? $user->id : null;

        // Données des pays et leurs villes
        $paysData = [
            [
                'name' => 'Congo',
                'code' => 'CG',
                'villes' => ['Brazzaville', 'Pointe-Noire']
            ],
            [
                'name' => 'RDC',
                'code' => 'CD',
                'villes' => ['Kinshasa', 'Lubumbashi']
            ],
            [
                'name' => 'Cameroun',
                'code' => 'CM',
                'villes' => ['Yaoundé', 'Douala']
            ],
            [
                'name' => 'France',
                'code' => 'FR',
                'villes' => ['Paris', 'Marseille']
            ],
            [
                'name' => 'Chine',
                'code' => 'CN',
                'villes' => ['Pékin', 'Shanghai']
            ],
            [
                'name' => 'Belgique',
                'code' => 'BE',
                'villes' => ['Bruxelles', 'Anvers']
            ],
            [
                'name' => 'Canada',
                'code' => 'CA',
                'villes' => ['Toronto', 'Montréal']
            ],
            [
                'name' => 'Gabon',
                'code' => 'GA',
                'villes' => ['Libreville', 'Port-Gentil']
            ],
            [
                'name' => 'Bénin',
                'code' => 'BJ',
                'villes' => ['Cotonou', 'Porto-Novo']
            ],
            [
                'name' => 'Côte d\'Ivoire',
                'code' => 'CI',
                'villes' => ['Abidjan', 'Yamoussoukro']
            ],
        ];

        $paysCount = 0;
        $villesCount = 0;
        $paysIndex = 1;

        foreach ($paysData as $pays) {
            // Vérifier si le pays existe déjà
            $existingPays = DB::table('pays')
                ->where('code_pays', $pays['code'])
                ->orWhere('name', $pays['name'])
                ->first();

            if ($existingPays) {
                $this->warn('   ⚠️  Le pays "' . $pays['name'] . '" existe déjà. Passage...');
                $paysId = $existingPays->id;
            } else {
                // Créer le pays
                $paysId = DB::table('pays')->insertGetId([
                    'code_pays_sys' => 'PAYS-SETUP-' . str_pad($paysIndex, 3, '0', STR_PAD_LEFT),
                    'code_pays' => $pays['code'],
                    'name' => $pays['name'],
                    'slug' => Str::slug($pays['name']),
                    'description' => 'Pays créé par setup:entreprise',
                    'status' => true,
                    'created_by' => $userId,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $paysCount++;
            }

            // Créer les villes pour ce pays
            $villeIndex = 1;
            foreach ($pays['villes'] as $villeName) {
                // Vérifier si la ville existe déjà
                $existingVille = DB::table('villes')
                    ->where('pays_id', $paysId)
                    ->where('name', $villeName)
                    ->first();

                if ($existingVille) {
                    continue; // Ville existe déjà, passer à la suivante
                }

                // Créer la ville
                DB::table('villes')->insert([
                    'code_ville_sys' => 'VILLE-SETUP-' . str_pad($paysIndex, 3, '0', STR_PAD_LEFT) . '-' . str_pad($villeIndex, 2, '0', STR_PAD_LEFT),
                    'code_ville' => 'VIL-' . $pays['code'] . '-' . str_pad($villeIndex, 2, '0', STR_PAD_LEFT),
                    'name' => $villeName,
                    'slug' => Str::slug($villeName),
                    'pays_id' => $paysId,
                    'status' => true,
                    'created_by' => $userId,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $villesCount++;
                $villeIndex++;
            }

            $paysIndex++;
        }

        return [
            'pays' => $paysCount,
            'villes' => $villesCount
        ];
    }

    /**
     * Créer le plan comptable complet
     */
    private function createPlanComptableComplet(): int
    {
        // Récupérer le premier utilisateur pour created_by
        $user = DB::table('users')->first();
        $userId = $user ? $user->id : null;

        // Vérifier si le plan comptable existe déjà
        $existingPlan = DB::table('plan_comptable')->where('code', '1')->first();
        if ($existingPlan) {
            $this->warn('   ⚠️  Un plan comptable existe déjà. Passage...');
            return DB::table('plan_comptable')->count();
        }

        // 1. Créer la version du plan comptable
        $version = VersionPlanComptable::firstOrCreate(
            ['code_version_plan_comptable' => 'V1.0'],
            [
                'name' => 'Plan Comptable Standard',
                'description' => 'Plan comptable standard créé par setup:entreprise',
                'status' => true,
                'created_by' => $userId,
            ]
        );

        // 2. Créer les catégories (Classes 1 à 7)
        // Note: Les codes doivent correspondre à ceux attendus par le frontend (CHARGE, IMMOBILISATION, etc.)
        $categories = [];
        $categoriesData = [
            ['code' => 'CLASSE1', 'name' => 'CLASSE 1 – CAPITAUX', 'description' => 'Capitaux propres et dettes à long terme'],
            ['code' => 'IMMOBILISATION', 'name' => 'CLASSE 2 – IMMOBILISATIONS', 'description' => 'Immobilisations'], // Code IMMOBILISATION pour compatibilité frontend
            ['code' => 'CLASSE3', 'name' => 'CLASSE 3 – STOCKS', 'description' => 'Stocks et en-cours'],
            ['code' => 'CLASSE4', 'name' => 'CLASSE 4 – TIERS', 'description' => 'Comptes de tiers'],
            ['code' => 'CLASSE5', 'name' => 'CLASSE 5 – FINANCIERS', 'description' => 'Comptes financiers'],
            ['code' => 'CHARGE', 'name' => 'CLASSE 6 – CHARGES', 'description' => 'Comptes de charges'], // Code CHARGE pour compatibilité frontend
            ['code' => 'CLASSE7', 'name' => 'CLASSE 7 – PRODUITS', 'description' => 'Comptes de produits'],
        ];

        foreach ($categoriesData as $catData) {
            $categorie = CategoriePlanComptable::firstOrCreate(
                ['code' => $catData['code']],
                [
                    'name' => $catData['name'],
                    'description' => $catData['description'],
                    'created_by' => $userId,
                ]
            );
            $categories[$catData['code']] = $categorie;
        }

        // 3. Créer les comptes avec leur hiérarchie
        $comptesParents = []; // Pour stocker les IDs des comptes parents
        $compteIndex = 1;

        // Map pour stocker les IDs des comptes par leur code (pour parent_code)
        $comptesByCode = [];

        // Fonction helper pour créer un compte depuis un tableau de données
        $createCompteFromArray = function($compteData) use (&$comptesByCode, $userId, $version, $categories) {
            $code = $compteData['code'];
            $codePlanComptable = $compteData['code_plan_comptable'];
            $codePlanComptableSys = $compteData['code_plan_comptable_sys'];
            $libelle = $compteData['libelle'];
            $niveau = $compteData['niveau'];
            $classe = (int)$compteData['classe'];
            $type = $compteData['type'];
            $nature = $compteData['nature'];
            $sensNormal = $compteData['sens_normal'];
            $parentCode = $compteData['parent_code'] ?? null;

            // Trouver le parent par son code si parent_code est fourni
            $parentId = null;
            if ($parentCode && isset($comptesByCode[$parentCode])) {
                $parentId = $comptesByCode[$parentCode];
            }

            // Déterminer la catégorie selon la classe
            $categorieCode = null;
            switch ($classe) {
                case 1:
                    $categorieCode = 'CLASSE1';
                    break;
                case 2:
                    $categorieCode = 'IMMOBILISATION';
                    break;
                case 3:
                    $categorieCode = 'CLASSE3';
                    break;
                case 4:
                    $categorieCode = 'CLASSE4';
                    break;
                case 5:
                    $categorieCode = 'CLASSE5';
                    break;
                case 6:
                    $categorieCode = 'CHARGE';
                    break;
                case 7:
                    $categorieCode = 'CLASSE7';
                    break;
            }
            $categorieId = $categorieCode && isset($categories[$categorieCode]) ? $categories[$categorieCode]->id : null;

            // Convertir sens_normal en sens_normal_debit
            $sensNormalDebit = $sensNormal === 'credit' ? 'credit' : 'debit';

            $now = now();
            $compte = PlanComptableInstance::updateOrCreate(
                ['code_plan_comptable' => $codePlanComptable],
                [
                    'code_plan_comptable_sys' => $codePlanComptableSys,
                    'code_plan_comptable' => $codePlanComptable,
                    'libelle' => $libelle,
                    'code' => $codePlanComptable,
                    'niveau' => $niveau,
                    'classe' => $classe,
                    'sens_normal_debit' => $sensNormalDebit,
                    'parent_id' => $parentId,
                    'parent_code' => $parentCode,
                    'categorie_plan_comptable_id' => $categorieId,
                    'version_plan_comptable_id' => $version->id,
                    'type' => $type,
                    'nature' => $nature,
                    'created_by' => $userId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );

            // Stocker l'ID du compte par son code pour les relations parent_code
            $comptesByCode[$code] = $compte->id;
            return $compte;
        };

        // CLASSE 1 – CAPITAUX
        $this->warn('   → Création CLASSE 1 – CAPITAUX...');
        
        $now = now();
        $comptes = PlanComptableOhadaClasse1Data::getData($userId, $now);


        // Créer tous les comptes de la classe 1 en utilisant createCompteFromArray
        foreach ($comptes as $compteData) {
            $createCompteFromArray($compteData);
        }

        // CLASSE 2 – IMMOBILISATIONS
        $this->warn('   → Création CLASSE 2 – IMMOBILISATIONS...');
        
        $comptes = PlanComptableOhadaClasse2Data::getData($userId, $now);
        
        // Créer tous les comptes de la classe 2 en utilisant createCompteFromArray
        foreach ($comptes as $compteData) {
            $createCompteFromArray($compteData);
        }

        // CLASSE 3 – STOCKS
        $this->warn('   → Création CLASSE 3 – STOCKS...');
        
        $comptes = PlanComptableOhadaClasse3Data::getData($userId, $now);
        
        // Créer tous les comptes de la classe 3 en utilisant createCompteFromArray
        foreach ($comptes as $compteData) {
            $createCompteFromArray($compteData);
        }

        // CLASSE 4 – TIERS
        $this->warn('   → Création CLASSE 4 – TIERS...');
        
        $comptes = PlanComptableOhadaClasse4Data::getData($userId, $now);
        
        // Créer tous les comptes de la classe 4 en utilisant createCompteFromArray
        foreach ($comptes as $compteData) {
            $createCompteFromArray($compteData);
        }

        // CLASSE 5 – FINANCIERS
        $this->warn('   → Création CLASSE 5 – FINANCIERS...');
        
        $comptes = PlanComptableOhadaClasse5Data::getData($userId, $now);
        
        // Créer tous les comptes de la classe 5 en utilisant createCompteFromArray
        foreach ($comptes as $compteData) {
            $createCompteFromArray($compteData);
        }

        // CLASSE 6 – CHARGES
        $this->warn('   → Création CLASSE 6 – CHARGES...');
        
        $comptes = PlanComptableOhadaClasse6Data::getData($userId, $now);
        
        // Créer tous les comptes de la classe 6 en utilisant createCompteFromArray
        foreach ($comptes as $compteData) {
            $createCompteFromArray($compteData);
        }

        // CLASSE 7 – PRODUITS
        $this->warn('   → Création CLASSE 7 – PRODUITS...');
        
        $comptes = PlanComptableOhadaClasse7Data::getData($userId, $now);
        
        // Créer tous les comptes de la classe 7 en utilisant createCompteFromArray
        foreach ($comptes as $compteData) {
            $createCompteFromArray($compteData);
        }

        // CLASSE 8 – COMPTES SPÉCIAUX
        $this->warn('   → Création CLASSE 8 – COMPTES SPÉCIAUX...');
        
        $comptes = PlanComptableOhadaClasse8Data::getData($userId, $now);
        
        // Créer tous les comptes de la classe 8 en utilisant createCompteFromArray
        foreach ($comptes as $compteData) {
            $createCompteFromArray($compteData);
        }

        return DB::table('plan_comptable')->count();
    }

    /**
     * Créer les types de taxes et les taxes
     */
    private function createTypesTaxesEtTaxes(int $entrepriseId): int
    {
        // Récupérer le premier utilisateur pour created_by
        $user = DB::table('users')->first();
        $userId = $user ? $user->id : null;

        // 1. Créer les types de taxes
        $typeTVA = TypeTaxe::firstOrCreate(
            ['code' => 'TVA'],
            [
                'name' => 'Taxe sur la Valeur Ajoutée',
                'description' => 'Taxe sur la Valeur Ajoutée (TVA)',
                'actif' => true,
                'created_by' => $userId,
            ]
        );

        $typeCA = TypeTaxe::firstOrCreate(
            ['code' => 'CA'],
            [
                'name' => 'Contribution Additionnelle',
                'description' => 'Contribution Additionnelle (CA)',
                'actif' => true,
                'created_by' => $userId,
            ]
        );

        // 2. Récupérer les comptes comptables pour les taxes
        // Les comptes sont globaux (pas de entreprise_id dans plan_comptable)
        // Compte TVA collectée (4455) - OHADA Classe 4, compte 445
        $compteTvaCollectee = PlanComptableInstance::where('code_plan_comptable', '4455')->first();
        
        // Compte TVA déductible (4456) - OHADA Classe 4, compte 445
        $compteTvaDeductible = PlanComptableInstance::where('code_plan_comptable', '4456')->first();
        
        // Vérifier que les comptes existent, sinon afficher un avertissement
        if (!$compteTvaCollectee) {
            $this->warn('   ⚠️  Compte TVA collectée (4455) non trouvé. Assurez-vous que le plan comptable a été créé.');
        }
        if (!$compteTvaDeductible) {
            $this->warn('   ⚠️  Compte TVA déductible (4456) non trouvé. Assurez-vous que le plan comptable a été créé.');
        }
        
        // Si les comptes n'existent pas, on ne peut pas créer les taxes avec les comptes
        // Mais on les crée quand même sans comptes pour ne pas bloquer la commande

        // 3. Créer les taxes principales
        // TVA-18 - Utiliser updateOrCreate pour mettre à jour les comptes si la taxe existe déjà
        $taxeTVA18 = Taxe::updateOrCreate(
            [
                'entreprise_id' => $entrepriseId,
                'code_taxe' => 'TVA-18'
            ],
            [
                'nom_taxe' => 'TVA 18%',
                'type_taxe_id' => $typeTVA->id,
                'parent_id' => null,
                'taux' => 18.00,
                'taux_applicable_parent' => null,
                'compte_collecte_id' => $compteTvaCollectee ? $compteTvaCollectee->id : null,
                'compte_deduction_id' => $compteTvaDeductible ? $compteTvaDeductible->id : null,
                'compte_refund_collecte_id' => $compteTvaCollectee ? $compteTvaCollectee->id : null,
                'periodicite' => 'MENSUELLE',
                'description' => 'Taxe sur la Valeur Ajoutée à 18%',
                'statut' => 'ACTIF',
                'est_comptabilisable' => true,
                'created_by' => $userId,
            ]
        );

        // TVA-0 - Utiliser updateOrCreate pour mettre à jour les comptes si la taxe existe déjà
        $taxeTVA0 = Taxe::updateOrCreate(
            [
                'entreprise_id' => $entrepriseId,
                'code_taxe' => 'TVA-0'
            ],
            [
                'nom_taxe' => 'TVA 0%',
                'type_taxe_id' => $typeTVA->id,
                'parent_id' => null,
                'taux' => 0.00,
                'taux_applicable_parent' => null,
                'compte_collecte_id' => $compteTvaCollectee ? $compteTvaCollectee->id : null,
                'compte_deduction_id' => $compteTvaDeductible ? $compteTvaDeductible->id : null,
                'compte_refund_collecte_id' => $compteTvaCollectee ? $compteTvaCollectee->id : null,
                'periodicite' => 'MENSUELLE',
                'description' => 'Taxe sur la Valeur Ajoutée à 0%',
                'statut' => 'ACTIF',
                'est_comptabilisable' => true,
                'created_by' => $userId,
            ]
        );

        // TVA-10 - Utiliser updateOrCreate pour mettre à jour les comptes si la taxe existe déjà
        $taxeTVA10 = Taxe::updateOrCreate(
            [
                'entreprise_id' => $entrepriseId,
                'code_taxe' => 'TVA-10'
            ],
            [
                'nom_taxe' => 'TVA 10%',
                'type_taxe_id' => $typeTVA->id,
                'parent_id' => null,
                'taux' => 10.00,
                'taux_applicable_parent' => null,
                'compte_collecte_id' => $compteTvaCollectee ? $compteTvaCollectee->id : null,
                'compte_deduction_id' => $compteTvaDeductible ? $compteTvaDeductible->id : null,
                'compte_refund_collecte_id' => $compteTvaCollectee ? $compteTvaCollectee->id : null,
                'periodicite' => 'MENSUELLE',
                'description' => 'Taxe sur la Valeur Ajoutée à 10%',
                'statut' => 'ACTIF',
                'est_comptabilisable' => true,
                'created_by' => $userId,
            ]
        );

        // 4. Créer la taxe enfant CA 5 (parent = TVA-18, taux_applicable_parent = 5%)
        // Utiliser updateOrCreate pour mettre à jour les comptes si la taxe existe déjà
        $taxeCA5 = Taxe::updateOrCreate(
            [
                'entreprise_id' => $entrepriseId,
                'code_taxe' => 'CA-5'
            ],
            [
                'nom_taxe' => 'CA 5%',
                'type_taxe_id' => $typeCA->id,
                'parent_id' => $taxeTVA18->id,
                'taux' => 5, // Le taux de la taxe enfant est généralement 0, c'est le taux_applicable_parent qui compte
                'taux_applicable_parent' => 5,
                'compte_collecte_id' => $compteTvaCollectee ? $compteTvaCollectee->id : null,
                'compte_deduction_id' => $compteTvaDeductible ? $compteTvaDeductible->id : null,
                'compte_refund_collecte_id' => $compteTvaCollectee ? $compteTvaCollectee->id : null,
                'periodicite' => 'MENSUELLE',
                'description' => 'Contribution Additionnelle de 5% sur la TVA 18%',
                'statut' => 'ACTIF',
                'est_comptabilisable' => true,
                'created_by' => $userId,
            ]
        );

        return DB::table('taxes')->where('entreprise_id', $entrepriseId)->count();
    }

    /**
     * Créer un département
     */
    private function createDepartment(int $entrepriseId): int
    {
        // Vérifier si un département existe déjà pour cette entreprise
        $existingDepartment = DB::table('departments')
            ->where('entreprise_id', $entrepriseId)
            ->where('code_department_sys', 'DEPT-SETUP-001')
            ->first();
        
        if ($existingDepartment) {
            $this->warn('   ⚠️  Le département existe déjà. Utilisation de l\'existant (ID: ' . $existingDepartment->id . ').');
            return $existingDepartment->id;
        }

        $departmentId = DB::table('departments')->insertGetId([
            'code_department_sys' => 'DEPT-SETUP-001',
            'code_department' => 'DEPT-001',
            'name' => 'Direction Générale',
            'slug' => 'direction-generale',
            'adresse' => 'Brazzaville, République du Congo',
            'telephone' => '+242 06 123 45 67',
            'email' => 'contact@asnec.com',
            'status' => true,
            'visible_acceuil' => true,
            'status_system' => true,
            'type' => 'DIRECTION',
            'entreprise_id' => $entrepriseId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $departmentId;
    }

    /**
     * Créer les utilisateurs et agents
     */
    private function createUsersAndAgents(array $roles): array
    {
        $usersAgents = [];

        foreach ($roles as $roleName => $role) {
            // Créer une personne
            $personneId = $this->createPersonne($roleName);
            
            // Créer un agent
            $agentId = DB::table('agents')->insertGetId([
                'personne_id' => $personneId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Créer un utilisateur
            $username = strtolower(str_replace([' ', '-'], ['', '-'], $roleName));
            $email = $username . '@asnec-setup.com';
            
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
                    'username' => $username,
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
    private function createPersonne(string $roleName): int
    {
        $noms = [
            'Commercial' => ['nom' => 'Dupont', 'prenom' => 'Jean', 'sexe' => 'M'],
            'System' => ['nom' => 'Martin', 'prenom' => 'Pierre', 'sexe' => 'M'],
            'Admin-Entreprise' => ['nom' => 'Bernard', 'prenom' => 'Marie', 'sexe' => 'F'],
            'Logisticien' => ['nom' => 'Dubois', 'prenom' => 'Paul', 'sexe' => 'M'],
            'Admin-Comptable' => ['nom' => 'Moreau', 'prenom' => 'Sophie', 'sexe' => 'F'],
            'Vendeur' => ['nom' => 'Lefebvre', 'prenom' => 'Thomas', 'sexe' => 'M'],
            'Comptable' => ['nom' => 'Garcia', 'prenom' => 'Julie', 'sexe' => 'F'],
        ];

        $nomData = $noms[$roleName] ?? ['nom' => 'User', 'prenom' => $roleName, 'sexe' => 'M'];
        $email = strtolower(str_replace([' ', '-'], ['', '-'], $roleName)) . '@asnec-setup.com';

        // Vérifier si la personne existe déjà
        $existingPersonne = DB::table('personnes')
            ->where('nom', $nomData['nom'])
            ->where('prenom', $nomData['prenom'])
            ->first();

        if ($existingPersonne) {
            return $existingPersonne->id;
        }

        // Générer un numéro de référence unique
        $refSysteme = 'REF-SETUP-' . strtoupper(substr($roleName, 0, 3)) . '-' . rand(1000, 9999);
        $refPays = 'REFPAYS-SETUP-' . rand(1000, 9999);
        $numeroPiece = 'CG-SETUP-' . rand(100000, 999999);

        $personneId = DB::table('personnes')->insertGetId([
            'nom' => $nomData['nom'],
            'ref_systeme' => $refSysteme,
            'ref_pays' => $refPays,
            'prenom' => $nomData['prenom'],
            'date_naissance' => now()->subYears(rand(25, 50))->format('Y-m-d'),
            'lieu_naissance' => 'Brazzaville',
            'sexe' => $nomData['sexe'],
            'groupe_sanguin' => ['A+', 'B+', 'AB+', 'O+'][rand(0, 3)],
            'statut_vie' => 'en vie',
            'nom_pere' => $nomData['nom'],
            'prenom_pere' => 'Père',
            'nom_mere' => $nomData['nom'],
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
     * Affecter les agents au département
     */
    private function assignAgentsToDepartment(array $usersAgents, int $departmentId): void
    {
        foreach ($usersAgents as $userAgent) {
            // Vérifier si l'affectation existe déjà
            $existing = DB::table('agent_department')
                ->where('agent_id', $userAgent['agent_id'])
                ->where('department_id', $departmentId)
                ->whereNull('end_date')
                ->first();

            if (!$existing) {
                DB::table('agent_department')->insert([
                    'agent_id' => $userAgent['agent_id'],
                    'department_id' => $departmentId,
                    'start_date' => now()->format('Y-m-d'),
                    'end_date' => null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    /**
     * Créer les journaux comptables
     */
    private function createJournauxComptables(int $entrepriseId): int
    {
        // Récupérer le premier utilisateur pour cree_par
        $user = DB::table('users')->first();
        $userId = $user ? $user->id : null;

        // Définir tous les journaux à créer
        $journauxData = [
            [
                'code' => 'VE',
                'libelle' => 'Journal des ventes',
                'type_journal' => 'vente',
                'prefixe_piece' => 'FA',
                'ordre_affichage' => 1,
                'couleur' => '#10b981',
                'icone' => 'heroicons:shopping-cart',
                'autoriser_saisie_manuelle' => false,
                'obliger_equilibre' => true,
                'obliger_piece_justificative' => true,
            ],
            [
                'code' => 'AC',
                'libelle' => 'Journal des achats',
                'type_journal' => 'achat',
                'prefixe_piece' => 'FC',
                'ordre_affichage' => 2,
                'couleur' => '#ef4444',
                'icone' => 'heroicons:shopping-bag',
                'autoriser_saisie_manuelle' => false,
                'obliger_equilibre' => true,
                'obliger_piece_justificative' => true,
            ],
            [
                'code' => 'BQ',
                'libelle' => 'Journal de banque',
                'type_journal' => 'banque',
                'prefixe_piece' => 'BQ',
                'ordre_affichage' => 3,
                'couleur' => '#3b82f6',
                'icone' => 'heroicons:building-library',
                'autoriser_saisie_manuelle' => true,
                'obliger_equilibre' => true,
                'obliger_piece_justificative' => false,
            ],
            [
                'code' => 'CA',
                'libelle' => 'Journal de caisse',
                'type_journal' => 'caisse',
                'prefixe_piece' => 'CA',
                'ordre_affichage' => 4,
                'couleur' => '#f59e0b',
                'icone' => 'heroicons:banknotes',
                'autoriser_saisie_manuelle' => true,
                'obliger_equilibre' => true,
                'obliger_piece_justificative' => false,
            ],
            [
                'code' => 'OD',
                'libelle' => 'Journal des opérations diverses',
                'type_journal' => 'operations_diverses',
                'prefixe_piece' => 'OD',
                'ordre_affichage' => 5,
                'couleur' => '#8b5cf6',
                'icone' => 'heroicons:document-text',
                'autoriser_saisie_manuelle' => true,
                'obliger_equilibre' => true,
                'obliger_piece_justificative' => false,
            ],
            [
                'code' => 'STJ',
                'libelle' => 'Journal de stock',
                'type_journal' => 'operations_diverses',
                'prefixe_piece' => 'STJ',
                'ordre_affichage' => 6,
                'couleur' => '#6366f1',
                'icone' => 'heroicons:cube',
                'autoriser_saisie_manuelle' => true,
                'obliger_equilibre' => true,
                'obliger_piece_justificative' => false,
            ],
            [
                'code' => 'PA',
                'libelle' => 'Journal de paie',
                'type_journal' => 'operations_diverses',
                'prefixe_piece' => 'PA',
                'ordre_affichage' => 7,
                'couleur' => '#ec4899',
                'icone' => 'heroicons:users',
                'autoriser_saisie_manuelle' => true,
                'obliger_equilibre' => true,
                'obliger_piece_justificative' => false,
            ],
            [
                'code' => 'IMMO',
                'libelle' => 'Journal des immobilisations',
                'type_journal' => 'operations_diverses',
                'prefixe_piece' => 'IMMO',
                'ordre_affichage' => 8,
                'couleur' => '#14b8a6',
                'icone' => 'heroicons:building-office',
                'autoriser_saisie_manuelle' => true,
                'obliger_equilibre' => true,
                'obliger_piece_justificative' => false,
            ],
            [
                'code' => 'BNK',
                'libelle' => 'Journal de banque (BNK)',
                'type_journal' => 'banque',
                'prefixe_piece' => 'BNK',
                'ordre_affichage' => 9,
                'couleur' => '#3b82f6',
                'icone' => 'heroicons:building-library',
                'autoriser_saisie_manuelle' => true,
                'obliger_equilibre' => true,
                'obliger_piece_justificative' => false,
            ],
            [
                'code' => 'BQ1',
                'libelle' => 'Journal de banque 1',
                'type_journal' => 'banque',
                'prefixe_piece' => 'BQ1',
                'ordre_affichage' => 10,
                'couleur' => '#3b82f6',
                'icone' => 'heroicons:building-library',
                'autoriser_saisie_manuelle' => true,
                'obliger_equilibre' => true,
                'obliger_piece_justificative' => false,
            ],
            [
                'code' => 'BQ2',
                'libelle' => 'Journal de banque 2',
                'type_journal' => 'banque',
                'prefixe_piece' => 'BQ2',
                'ordre_affichage' => 11,
                'couleur' => '#3b82f6',
                'icone' => 'heroicons:building-library',
                'autoriser_saisie_manuelle' => true,
                'obliger_equilibre' => true,
                'obliger_piece_justificative' => false,
            ],
            [
                'code' => 'CB',
                'libelle' => 'Journal carte bancaire',
                'type_journal' => 'banque',
                'prefixe_piece' => 'CB',
                'ordre_affichage' => 12,
                'couleur' => '#06b6d4',
                'icone' => 'heroicons:credit-card',
                'autoriser_saisie_manuelle' => true,
                'obliger_equilibre' => true,
                'obliger_piece_justificative' => false,
            ],
            [
                'code' => 'EX',
                'libelle' => 'Journal d\'extourne',
                'type_journal' => 'extourne',
                'prefixe_piece' => 'EX',
                'ordre_affichage' => 13,
                'couleur' => '#f97316',
                'icone' => 'heroicons:arrow-uturn-left',
                'autoriser_saisie_manuelle' => true,
                'obliger_equilibre' => true,
                'obliger_piece_justificative' => false,
            ],
        ];

        $createdCount = 0;
        $journalNumber = 1;

        foreach ($journauxData as $journalData) {
            // Vérifier si le journal existe déjà pour cette entreprise
            $existingJournal = JournalComptable::where('entreprise_id', $entrepriseId)
                ->where('code', $journalData['code'])
                ->first();

            if ($existingJournal) {
                $this->warn('   ⚠️  Le journal "' . $journalData['code'] . '" existe déjà. Passage...');
                continue;
            }

            // Générer un identifiant unique
            $identifiant = 'JRN' . str_pad($journalNumber, 6, '0', STR_PAD_LEFT);

            // Récupérer le compte de trésorerie approprié selon le type de journal
            $compteTresorerieId = null;
            $compteDefautTresorerieId = null;
            
            if (in_array($journalData['type_journal'], ['banque', 'caisse'])) {
                // Pour les journaux de banque : utiliser 521 (Banques) comme compte par défaut
                // Pour les journaux de caisse : utiliser 571 (Caisse siège social) comme compte par défaut
                if ($journalData['type_journal'] === 'banque') {
                    // Chercher le compte 521 (exact ou LIKE)
                    $compteDefaut = PlanComptableInstance::where('code', '521')
                        ->orWhere('code', 'LIKE', '521%')
                        ->orderBy('code')
                        ->first();
                    
                    if ($compteDefaut) {
                        $compteDefautTresorerieId = $compteDefaut->id;
                    }
                    
                    // Pour compte_tresorerie_id spécifique, chercher 512000 ou 511000
                    $compteTresorerie = PlanComptableInstance::where('code', '512000')->first();
                    if (!$compteTresorerie) {
                        $compteTresorerie = PlanComptableInstance::where('code', '511000')->first();
                    }
                    if ($compteTresorerie) {
                        $compteTresorerieId = $compteTresorerie->id;
                    }
                } else { // caisse
                    // Chercher le compte 571 (exact ou LIKE)
                    $compteDefaut = PlanComptableInstance::where('code', '571')
                        ->orWhere('code', 'LIKE', '571%')
                        ->orderBy('code')
                        ->first();
                    
                    if ($compteDefaut) {
                        $compteDefautTresorerieId = $compteDefaut->id;
                    }
                    
                    // Pour compte_tresorerie_id spécifique, chercher 541000
                    $compteTresorerie = PlanComptableInstance::where('code', '541000')->first();
                    if ($compteTresorerie) {
                        $compteTresorerieId = $compteTresorerie->id;
                    }
                }
            }

            // Créer le journal
            JournalComptable::create([
                'identifiant' => $identifiant,
                'entreprise_id' => $entrepriseId,
                'code' => $journalData['code'],
                'libelle' => $journalData['libelle'],
                'type_journal' => $journalData['type_journal'],
                'prefixe_piece' => $journalData['prefixe_piece'],
                'numero_piece_actuel' => 1,
                'format_numero' => '{CODE}-{YEAR}-{NUM:5}',
                'ordre_affichage' => $journalData['ordre_affichage'],
                'couleur' => $journalData['couleur'],
                'icone' => $journalData['icone'],
                'autoriser_saisie_manuelle' => $journalData['autoriser_saisie_manuelle'],
                'obliger_equilibre' => $journalData['obliger_equilibre'],
                'obliger_piece_justificative' => $journalData['obliger_piece_justificative'],
                'compte_tresorerie_id' => $compteTresorerieId,
                'compte_defaut_tresorerie_id' => $compteDefautTresorerieId,
                'actif' => true,
                'cloture' => false,
                'cree_par' => $userId,
                'date_creation' => now(),
            ]);

            $createdCount++;
            $journalNumber++;
        }

        return $createdCount;
    }

    /**
     * Créer les moyens de paiement et les associer aux journaux comptables
     */
    private function createMoyensPaiement(int $entrepriseId): int
    {
        // Récupérer le premier utilisateur pour created_by
        $user = DB::table('users')->first();
        $userId = $user ? $user->id : null;

        // Récupérer les journaux comptables nécessaires
        $journalCaisse = JournalComptable::where('entreprise_id', $entrepriseId)
            ->where('code', 'CA')
            ->first();
        
        $journalBanque = JournalComptable::where('entreprise_id', $entrepriseId)
            ->where('code', 'BQ')
            ->first();
        
        $journalCarteBancaire = JournalComptable::where('entreprise_id', $entrepriseId)
            ->where('code', 'CB')
            ->first();

        // Si le journal CB n'existe pas, utiliser BQ par défaut
        if (!$journalCarteBancaire) {
            $journalCarteBancaire = $journalBanque;
        }

        // Définir les moyens de paiement à créer
        $moyensPaiementData = [
            [
                'code' => 'ESPECES',
                'name' => 'Espèces',
                'description' => 'Paiement en espèces',
                'journal_code' => 'CA', // Journal de caisse
            ],
            [
                'code' => 'CHEQUE',
                'name' => 'Chèque',
                'description' => 'Paiement par chèque',
                'journal_code' => 'BQ', // Journal de banque
            ],
            [
                'code' => 'VIREMENT',
                'name' => 'Virement',
                'description' => 'Paiement par virement bancaire',
                'journal_code' => 'BQ', // Journal de banque
            ],
            [
                'code' => 'CARTE_BANCAIRE',
                'name' => 'Carte bancaire',
                'description' => 'Paiement par carte bancaire',
                'journal_code' => 'CB', // Journal carte bancaire (ou BQ si CB n'existe pas)
            ],
            [
                'code' => 'MOBILE_MONEY',
                'name' => 'Mobile Money',
                'description' => 'Paiement par mobile money',
                'journal_code' => 'CA', // Journal de caisse (ou BQ selon le contexte)
            ],
        ];

        $createdCount = 0;

        foreach ($moyensPaiementData as $moyenData) {
            // Déterminer le journal à associer
            $journalId = null;
            if ($moyenData['journal_code'] === 'CA' && $journalCaisse) {
                $journalId = $journalCaisse->id;
            } elseif ($moyenData['journal_code'] === 'BQ' && $journalBanque) {
                $journalId = $journalBanque->id;
            } elseif ($moyenData['journal_code'] === 'CB' && $journalCarteBancaire) {
                $journalId = $journalCarteBancaire->id;
            }

            // Vérifier si le moyen de paiement existe déjà
            $existingMoyen = DB::table('moyen_paiement')
                ->where('code', $moyenData['code'])
                ->first();

            if ($existingMoyen) {
                $this->warn('   ⚠️  Le moyen de paiement "' . $moyenData['name'] . '" existe déjà. Passage...');
                continue;
            }

            // Créer le moyen de paiement en utilisant le modèle pour éviter le boot() qui génère un code
            // On utilise DB::table pour éviter que le boot() du modèle ne génère un code automatique
            DB::table('moyen_paiement')->insert([
                'code' => $moyenData['code'],
                'name' => $moyenData['name'],
                'description' => $moyenData['description'],
                'status' => 'actif',
                'journal_id' => $journalId,
                'created_by' => $userId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $createdCount++;
        }

        return $createdCount;
    }

    /**
     * Créer les conditions de règlement
     */
    private function createConditionsReglement(): int
    {
        // Récupérer le premier utilisateur pour created_by
        $user = DB::table('users')->first();
        $userId = $user ? $user->id : null;

        // Définir les conditions de règlement à créer
        $conditionsData = [
            [
                'code' => 'A_LA_RECEPTION',
                'name' => 'À la réception',
                'nombre_jours' => 0,
                'fin_mois' => false,
            ],
            [
                'code' => 'DANS_30_JOURS',
                'name' => 'Dans les 30 jours',
                'nombre_jours' => 30,
                'fin_mois' => false,
            ],
            [
                'code' => 'DANS_60_JOURS',
                'name' => 'Dans les 60 jours',
                'nombre_jours' => 60,
                'fin_mois' => false,
            ],
            [
                'code' => 'APRES_SERVICE_LIVRE',
                'name' => 'Après service livré',
                'nombre_jours' => 0,
                'fin_mois' => false,
            ],
        ];

        $createdCount = 0;

        foreach ($conditionsData as $conditionData) {
            // Vérifier si la condition existe déjà
            $existingCondition = DB::table('conditions_reglement')
                ->where('code', $conditionData['code'])
                ->first();

            if ($existingCondition) {
                $this->warn('   ⚠️  La condition de règlement "' . $conditionData['name'] . '" existe déjà. Passage...');
                continue;
            }

            // Créer la condition de règlement en utilisant DB::table pour éviter le boot() qui génère un code automatique
            DB::table('conditions_reglement')->insert([
                'code' => $conditionData['code'],
                'name' => $conditionData['name'],
                'nombre_jours' => $conditionData['nombre_jours'],
                'fin_mois' => $conditionData['fin_mois'],
                'status' => 'actif',
                'created_by' => $userId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $createdCount++;
        }

        return $createdCount;
    }

    /**
     * Créer les catégories de prestations, prestations, articles et services
     */
    private function createCategoriesPrestationsEtPrestations(int $entrepriseId): int
    {
        // Récupérer le premier utilisateur pour created_by
        $user = DB::table('users')->first();
        $userId = $user ? $user->id : null;

        // Récupérer les taxes
        $taxeTVA18 = Taxe::where('entreprise_id', $entrepriseId)->where('code_taxe', 'TVA-18')->first();
        $taxeTVA10 = Taxe::where('entreprise_id', $entrepriseId)->where('code_taxe', 'TVA-10')->first();
        $taxeTVA0 = Taxe::where('entreprise_id', $entrepriseId)->where('code_taxe', 'TVA-0')->first();

        // Récupérer les comptes comptables pour les catégories
        $compteVente = PlanComptableInstance::where('code_plan_comptable', '701100')->first(); // Ventes produits finis locaux
        $compteAchat = PlanComptableInstance::where('code_plan_comptable', '601100')->first(); // Achats de marchandises locales
        $compteStock = PlanComptableInstance::where('code_plan_comptable', '371000')->first(); // Marchandises
        $compteVariationStock = PlanComptableInstance::where('code_plan_comptable', '603100')->first(); // Variation de stocks marchandises
        
        // Récupérer les comptes par défaut (701 et 601) pour les assigner automatiquement
        $compteDefautVente = PlanComptableInstance::where('code', '701')
            ->orWhere('code', 'LIKE', '701%')
            ->orderBy('code')
            ->first();
        $compteDefautAchat = PlanComptableInstance::where('code', '601')
            ->orWhere('code', 'LIKE', '601%')
            ->orderBy('code')
            ->first();

        // Définir les catégories de prestations avec leurs taxes (noms adaptés au marché africain/OHADA)
        $categoriesData = [
            [
                'code' => 'CAT_TVA18',
                'name' => 'Services et Prestations Standards',
                'type' => 'SERVICE',
                'taxe' => $taxeTVA18,
                'description' => 'Catégorie pour les services et prestations soumis à la TVA au taux standard de 18%',
            ],
            [
                'code' => 'CAT_TVA10',
                'name' => 'Services et Prestations Réduits',
                'type' => 'SERVICE',
                'taxe' => $taxeTVA10,
                'description' => 'Catégorie pour les services et prestations soumis à la TVA au taux réduit de 10%',
            ],
            [
                'code' => 'CAT_TVA0',
                'name' => 'Services et Prestations Exonérés',
                'type' => 'SERVICE',
                'taxe' => $taxeTVA0,
                'description' => 'Catégorie pour les services et prestations exonérés de TVA (taux 0%)',
            ],
        ];

        $prestationsCount = 0;

        foreach ($categoriesData as $catData) {
            if (!$catData['taxe']) {
                $this->warn('   ⚠️  Taxe non trouvée pour la catégorie "' . $catData['name'] . '". Passage...');
                continue;
            }

            // Créer la catégorie de prestation avec les comptes par défaut
            $categorie = CategoriePrestation::firstOrCreate(
                ['code_categorie_prestation' => $catData['code']],
                [
                    'name' => $catData['name'],
                    'type' => $catData['type'],
                    'compte_base_id' => $compteVente ? $compteVente->id : null, // Compte de base pour le montant HT
                    'compte_plan_comptable_vente_id' => $compteVente ? $compteVente->id : null,
                    'compte_plan_comptable_achat_id' => $compteAchat ? $compteAchat->id : null,
                    'compte_stock_plan_comptable_id' => $compteStock ? $compteStock->id : null,
                    'compte_variation_stock_plan_comptable_id' => $compteVariationStock ? $compteVariationStock->id : null,
                    'compte_defaut_vente_id' => $compteDefautVente ? $compteDefautVente->id : null, // Compte par défaut pour les ventes (701)
                    'compte_defaut_achat_id' => $compteDefautAchat ? $compteDefautAchat->id : null, // Compte par défaut pour les achats (601)
                    'created_by' => $userId,
                ]
            );
            
            // Mettre à jour les comptes par défaut si la catégorie existait déjà mais n'avait pas ces comptes
            if ($categorie->wasRecentlyCreated === false) {
                $updateData = [];
                if (!$categorie->compte_defaut_vente_id && $compteDefautVente) {
                    $updateData['compte_defaut_vente_id'] = $compteDefautVente->id;
                }
                if (!$categorie->compte_defaut_achat_id && $compteDefautAchat) {
                    $updateData['compte_defaut_achat_id'] = $compteDefautAchat->id;
                }
                if (!empty($updateData)) {
                    $categorie->update($updateData);
                }
            }

            // Lier la catégorie à la taxe via la table pivot
            if (!$categorie->taxes()->where('taxe_id', $catData['taxe']->id)->exists()) {
                $categorie->taxes()->attach($catData['taxe']->id);
            }

            // Définir les noms d'articles et services selon la catégorie (adaptés au marché africain/OHADA)
            $articlesNames = [];
            $servicesNames = [];
            
            if ($catData['code'] === 'CAT_TVA18') {
                // Services standards (TVA 18%)
                $articlesNames = ['Équipement informatique', 'Matériel de bureau'];
                $servicesNames = ['Consultation et conseil', 'Services de maintenance'];
            } elseif ($catData['code'] === 'CAT_TVA10') {
                // Services réduits (TVA 10%)
                $articlesNames = ['Fournitures de bureau', 'Équipements professionnels'];
                $servicesNames = ['Formation et développement', 'Services de support'];
            } else { // CAT_TVA0
                // Services exonérés (TVA 0%)
                $articlesNames = ['Livres et documentation', 'Matériel éducatif'];
                $servicesNames = ['Services sociaux', 'Services éducatifs'];
            }

            // Créer 2 prestations de type ARTICLE
            for ($i = 0; $i < 2; $i++) {
                $articleName = $articlesNames[$i];
                $prestation = Prestation::create([
                    'name' => $articleName,
                    'designation_commerciale' => $articleName,
                    'description' => $articleName . ' - Catégorie ' . $catData['name'],
                    'type' => 'ARTICLE',
                    'categorie_prestation_id' => $categorie->id, // Lier la prestation à la catégorie
                    'prix' => 10000 + (($i + 1) * 1000), // Prix en centimes
                    'prix_achat' => 5000 + (($i + 1) * 500),
                    'is_active' => true,
                    'destine_vente' => true,
                    'acompte_autorise' => true,
                    'created_by' => $userId,
                ]);

                // Créer l'article associé en utilisant DB::table pour éviter le boot() qui génère un code automatique
                DB::table('articles')->insert([
                    'code_article' => 'ART-' . $catData['code'] . '-' . ($i + 1),
                    'code_article_sys' => 'ART-' . str_pad($prestation->id, 6, '0', STR_PAD_LEFT),
                    'designation' => $articleName,
                    'description' => $articleName . ' - Catégorie ' . $catData['name'],
                    'categorie_prestation_id' => $categorie->id,
                    'prestation_id' => $prestation->id,
                    'destine_vente' => true,
                    'perissable' => false,
                    'acompte_autorise' => true,
                    'stock_minimum' => 10,
                    'unite_mesure' => 'PCS',
                    'is_active' => true,
                    'created_by' => $userId,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $prestationsCount++;
            }

            // Créer 2 prestations de type SERVICE
            for ($i = 0; $i < 2; $i++) {
                $serviceName = $servicesNames[$i];
                $prestation = Prestation::create([
                    'name' => $serviceName,
                    'designation_commerciale' => $serviceName,
                    'description' => $serviceName . ' - Catégorie ' . $catData['name'],
                    'type' => 'SERVICE',
                    'categorie_prestation_id' => $categorie->id, // Lier la prestation à la catégorie
                    'prix' => 15000 + (($i + 1) * 1000), // Prix en centimes
                    'prix_achat' => 8000 + (($i + 1) * 500),
                    'is_active' => true,
                    'destine_vente' => true,
                    'acompte_autorise' => true,
                    'created_by' => $userId,
                ]);

                // Créer le service associé en utilisant DB::table pour éviter le boot() qui génère un code automatique
                DB::table('services')->insert([
                    'code_service' => 'SRV-' . $catData['code'] . '-' . ($i + 1),
                    'code_service_sys' => 'SRV-' . str_pad($prestation->id, 6, '0', STR_PAD_LEFT),
                    'designation' => $serviceName,
                    'description' => $serviceName . ' - Catégorie ' . $catData['name'],
                    'categorie_prestation_id' => $categorie->id,
                    'prestation_id' => $prestation->id,
                    'destine_vente' => true,
                    'acompte_autorise' => true,
                    'is_active' => true,
                    'is_free' => false,
                    'created_by' => $userId,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $prestationsCount++;
            }
        }

        return $prestationsCount;
    }

    /**
     * Afficher un résumé
     */
    private function displaySummary(int $entrepriseId, int $departmentId, array $usersAgents): void
    {
        $this->info('📊 Résumé de la configuration :');
        $this->info('');
        $this->info('   🏢 Entreprise ID : ' . $entrepriseId);
        $this->info('   🏛️  Département ID : ' . $departmentId);
        $this->info('');
        $this->info('   👥 Utilisateurs créés :');
        foreach ($usersAgents as $userAgent) {
            $this->info('      • ' . $userAgent['role_name'] . ' : ' . $userAgent['email'] . ' (password)');
        }
        $this->info('');
    }
}

