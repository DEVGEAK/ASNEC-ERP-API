<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Artisan;

class GenerateCompleteDemoDataCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'demo-health:generate
                            {--force : Forcer la génération même si des données existent déjà}
                            {--skip-confirmations : Passer toutes les confirmations}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Générer un jeu complet de données de démonstration pour présentation aux professionnels de santé';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $force = $this->option('force');
        $skipConfirmations = $this->option('skip-confirmations');

        $this->displayBanner();

        // Vérification préalable
        if (!$force && !$skipConfirmations) {
            if (!$this->confirm('⚠️  Cette commande va générer un jeu complet de données de démonstration. Continuer ?', true)) {
                $this->info('Génération annulée.');
                return 0;
            }
        }

        $startTime = now();
        $this->info("🚀 Début de la génération complète des données de démonstration...");
        $this->newLine();

        try {
            // ÉTAPE 0: Permissions, Rôles, Utilisateurs
            $this->info('━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━');
            $this->info('📋 ÉTAPE 0: Système d\'authentification');
            $this->info('━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━');
            $this->generateAuthenticationSystem();
            $this->newLine();

            // ÉTAPE 1: Départements
            $this->info('━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━');
            $this->info('🏥 ÉTAPE 1: Structure organisationnelle');
            $this->info('━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━');
            $this->generateDepartments();
            $this->newLine();

            // ÉTAPE 2: Prestations et Tarifs
            $this->info('━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━');
            $this->info('💰 ÉTAPE 2: Prestations et tarification');
            $this->info('━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━');
            $this->generatePrestationsAndTarifs();
            $this->newLine();

            // ÉTAPE 3: Référentiels Médicaux
            $this->info('━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━');
            $this->info('🩺 ÉTAPE 3: Référentiels médicaux');
            $this->info('━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━');
            $this->generateMedicalReferences();
            $this->newLine();

            // ÉTAPE 4: Assistants Consultation
            $this->info('━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━');
            $this->info('🤖 ÉTAPE 4: Assistants de consultation (IA)');
            $this->info('━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━');
            $this->generateAssistantConsultations();
            $this->newLine();

            // ÉTAPE 5: Patients
            $this->info('━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━');
            $this->info('👤 ÉTAPE 5: Patients');
            $this->info('━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━');
            $this->generatePatients();
            $this->newLine();

            // ÉTAPE 6: Réceptions
            $this->info('━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━');
            $this->info('📥 ÉTAPE 6: Réceptions');
            $this->info('━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━');
            $this->generateReceptions();
            $this->newLine();

            // ÉTAPE 7: Rendez-vous
            $this->info('━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━');
            $this->info('📅 ÉTAPE 7: Rendez-vous');
            $this->info('━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━');
            $this->generateRendezVous();
            $this->newLine();

            // ÉTAPE 8: Consultations
            $this->info('━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━');
            $this->info('📋 ÉTAPE 8: Consultations complètes');
            $this->info('━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━');
            $this->generateConsultations();
            $this->newLine();

            $duration = now()->diffInSeconds($startTime);
            $this->displaySuccessMessage($duration);

            return 0;

        } catch (\Exception $e) {
            $this->error('❌ Erreur lors de la génération: ' . $e->getMessage());
            $this->error('Trace: ' . $e->getTraceAsString());
            return 1;
        }
    }

    private function displayBanner(): void
    {
        $this->newLine();
        $this->info('╔═══════════════════════════════════════════════════════════════════╗');
        $this->info('║     GÉNÉRATION COMPLÈTE DES DONNÉES DE DÉMONSTRATION ASNEC        ║');
        $this->info('║                  Système de Gestion Hospitalière                  ║');
        $this->info('╚═══════════════════════════════════════════════════════════════════╝');
        $this->newLine();
    }

    private function generateAuthenticationSystem(): void
    {
        $this->info('   → Génération des modules...');
        $this->generateModules();
        $this->info('   ✅ Modules créés');

        $this->info('   → Génération des permissions...');
        $this->generatePermissions();
        $this->info('   ✅ Permissions créées');

        $this->info('   → Génération des rôles...');
        $this->generateRoles();
        $this->info('   ✅ Rôles créés');

        $this->info('   → Génération des personnes (agents)...');
        $this->generatePersonnesForAgents();
        $this->info('   ✅ Personnes créées');

        $this->info('   → Génération des agents...');
        $this->generateAgents();
        $this->info('   ✅ Agents créés');

        $this->info('   → Génération des utilisateurs...');
        $this->generateUsers();
        $this->info('   ✅ Utilisateurs créés');

        $this->info('   → Attribution des rôles aux utilisateurs...');
        $this->assignRolesToUsers();
        $this->info('   ✅ Rôles attribués');

        $this->info('   → Attribution des permissions aux rôles...');
        $this->assignPermissionsToRoles();
        $this->info('   ✅ Permissions attribuées');

        $this->info('   → Affectation des agents aux départements (en attente)...');
        $this->info('   ✅ Sera fait après création des départements');
    }

    private function generateModules(): bool
    {
        $modules = [
            ['libelle' => 'dépense', 'slug' => 'depense', 'code_module_sys' => 'DEP001', 'actif' => 1],
            ['libelle' => 'recette', 'slug' => 'recette', 'code_module_sys' => 'REC001', 'actif' => 1],
            ['libelle' => 'comptabilité', 'slug' => 'comptabilite', 'code_module_sys' => 'CPT001', 'actif' => 1],
            ['libelle' => 'budgétaire', 'slug' => 'budgetaire', 'code_module_sys' => 'BDG001', 'actif' => 1],
            ['libelle' => 'consultation-externe', 'slug' => 'consultation-externe', 'code_module_sys' => 'CEX001', 'actif' => 1],
            ['libelle' => 'gestion de rendez-vous', 'slug' => 'gestion-rendez-vous', 'code_module_sys' => 'GRV001', 'actif' => 1],
            ['libelle' => 'hospitalisation', 'slug' => 'hospitalisation', 'code_module_sys' => 'HOS001', 'actif' => 1],
            ['libelle' => 'caisse', 'slug' => 'caisse', 'code_module_sys' => 'CAI001', 'actif' => 1],
            ['libelle' => 'utilisateurs', 'slug' => 'users', 'code_module_sys' => 'USR001', 'actif' => 1], // ID: 9
            ['libelle' => 'pharmacie', 'slug' => 'pharmacie', 'code_module_sys' => 'PHA001', 'actif' => 1],
            ['libelle' => 'laboratoire', 'slug' => 'laboratoire', 'code_module_sys' => 'LAB001', 'actif' => 1],
            ['libelle' => 'ressources humaines', 'slug' => 'ressources-humaines', 'code_module_sys' => 'RH001', 'actif' => 1],
            ['libelle' => 'stock et inventaire', 'slug' => 'stock-inventaire', 'code_module_sys' => 'STK001', 'actif' => 1],
            ['libelle' => 'gynecologie', 'slug' => 'gynecologie', 'code_module_sys' => 'GYN001', 'actif' => 1],
            ['libelle' => 'urgences', 'slug' => 'urgences', 'code_module_sys' => 'URG001', 'actif' => 1],
            ['libelle' => 'Administration', 'slug' => 'administration', 'code_module_sys' => 'ADM001', 'actif' => 1], // ID: 16
        ];

        // Désactiver les contraintes de clés étrangères
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');

        DB::table('modules')->truncate();

        // Réactiver les contraintes
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');

        foreach ($modules as $module) {
            \Asnec\Referentiels\App\Models\Module::create($module);
        }

        return true;
    }

    private function generatePermissions(): bool
    {
        $permissions = [
            ["name" => "Gestion des groupes", "slug" => "menu-group", "status" => 1, "parent" => null, "module_id" => 9, "code_permission_sys" => "USR-GRP-MENU"],
            ["name" => "Liste des groupes", "slug" => "list-group", "status" => 1, "parent" => 1, "module_id" => 9, "code_permission_sys" => "USR-GRP-LIST"],
            ["name" => "Ajout des groupes", "slug" => "create-group", "status" => 1, "parent" => 1, "module_id" => 9, "code_permission_sys" => "USR-GRP-CREATE"],
            ["name" => "Modification des groupes", "slug" => "update-group", "status" => 1, "parent" => 1, "module_id" => 9, "code_permission_sys" => "USR-GRP-UPDATE"],
            ["name" => "Suppression des groupes", "slug" => "delete-group", "status" => 1, "parent" => 1, "module_id" => 9, "code_permission_sys" => "USR-GRP-DELETE"],
            ["name" => "Affichage des groupes", "slug" => "show-group", "status" => 1, "parent" => 1, "module_id" => 9, "code_permission_sys" => "USR-GRP-SHOW"],

            ["name" => "Gestion des utilisateurs", "slug" => "menu-user", "status" => 1, "parent" => null, "module_id" => 9, "code_permission_sys" => "USR-USER-MENU"],
            ["name" => "Liste des utilisateurs", "slug" => "list-user", "status" => 1, "parent" => 7, "module_id" => 9, "code_permission_sys" => "USR-USER-LIST"],
            ["name" => "Ajout des utilisateurs", "slug" => "create-user", "status" => 1, "parent" => 7, "module_id" => 9, "code_permission_sys" => "USR-USER-CREATE"],
            ["name" => "Modification des utilisateurs", "slug" => "update-user", "status" => 1, "parent" => 7, "module_id" => 9, "code_permission_sys" => "USR-USER-UPDATE"],
            ["name" => "Suppression des utilisateurs", "slug" => "delete-user", "status" => 1, "parent" => 7, "module_id" => 9, "code_permission_sys" => "USR-USER-DELETE"],
            ["name" => "Affichage des utilisateurs", "slug" => "show-user", "status" => 1, "parent" => 7, "module_id" => 9, "code_permission_sys" => "USR-USER-SHOW"],

            ["name" => "Gestion des rôles", "slug" => "menu-role", "status" => 1, "parent" => null, "module_id" => 9, "code_permission_sys" => "USR-ROLE-MENU"],
            ["name" => "Liste des rôles", "slug" => "list-role", "status" => 1, "parent" => 13, "module_id" => 9, "code_permission_sys" => "USR-ROLE-LIST"],
            ["name" => "Ajout des rôles", "slug" => "create-role", "status" => 1, "parent" => 13, "module_id" => 9, "code_permission_sys" => "USR-ROLE-CREATE"],
            ["name" => "Modification des rôles", "slug" => "update-role", "status" => 1, "parent" => 13, "module_id" => 9, "code_permission_sys" => "USR-ROLE-UPDATE"],
            ["name" => "Suppression des rôles", "slug" => "delete-role", "status" => 1, "parent" => 13, "module_id" => 9, "code_permission_sys" => "USR-ROLE-DELETE"],
            ["name" => "Affichage des rôles", "slug" => "show-role", "status" => 1, "parent" => 13, "module_id" => 9, "code_permission_sys" => "USR-ROLE-SHOW"],

            ["name" => "Gestion des permissions", "slug" => "menu-permission", "status" => 1, "parent" => null, "module_id" => 9, "code_permission_sys" => "USR-PERM-MENU"],
            ["name" => "Liste des permissions", "slug" => "list-permission", "status" => 1, "parent" => 19, "module_id" => 9, "code_permission_sys" => "USR-PERM-LIST"],

            ["name" => "Permissions Admin", "slug" => "menu-admin", "status" => 1, "parent" => null, "module_id" => 16, "code_permission_sys" => "GEN-DASH-ADM"],
            ["name" => "Dashboard SIC", "slug" => "dash-sic", "status" => 1, "parent" => 21, "module_id" => 16, "code_permission_sys" => "GEN-DASH-SIC"],
            ["name" => "Administration système", "slug" => "admin-system", "status" => 1, "parent" => 21, "module_id" => 16, "code_permission_sys" => "ADM-SYS"],
            ["name" => "Administration référentiel", "slug" => "admin-referentiel", "status" => 1, "parent" => 21, "module_id" => 16, "code_permission_sys" => "ADM-REF"],
        ];

        // Désactiver les contraintes de clés étrangères
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');

        // Vider les tables dans le bon ordre
        DB::table('role_permission')->truncate();
        DB::table('permissions')->truncate();

        // Réactiver les contraintes
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');

        foreach ($permissions as $permission) {
            \Asnec\Referentiels\App\Models\Permission::create($permission);
        }

        return true;
    }

    private function generateRoles(): bool
    {
        $roles = [
            ['name' => 'Receptionniste', 'description' => 'Réceptionniste général', 'code_role_sys' => 'REC-GEN'],
            ['name' => 'Commercial', 'description' => 'Responsable Commercial', 'code_role_sys' => 'COM-RES'],
            ['name' => 'System', 'description' => 'Administrateur Système', 'code_role_sys' => 'SYS-ADM'],
            ['name' => 'Admin-Entreprise', 'description' => 'Administrateur Entreprise', 'code_role_sys' => 'ADM-ENT'],
            ['name' => 'Admin-Labo', 'description' => 'Administrateur Laboratoire', 'code_role_sys' => 'ADM-LAB'],
            ['name' => 'Admin-Health', 'description' => 'Administrateur Santé', 'code_role_sys' => 'ADM-HLT'],
            ['name' => 'Maintenancier', 'description' => 'Responsable Maintenance', 'code_role_sys' => 'MAI-RES'],
            ['name' => 'Logisticien', 'description' => 'Responsable Logistique', 'code_role_sys' => 'LOG-RES'],
            ['name' => 'Receptionniste-Health', 'description' => 'Réceptionniste Santé', 'code_role_sys' => 'REC-HLT'],
            ['name' => 'Receptionniste-Labo', 'description' => 'Réceptionniste Laboratoire', 'code_role_sys' => 'REC-LAB'],
            ['name' => 'Consultation-Generale', 'description' => 'Médecin Consultation Générale', 'code_role_sys' => 'CON-GEN'],
            ['name' => 'Admin-Comptable', 'description' => 'Administrateur Comptable', 'code_role_sys' => 'ADM-CPT'],
        ];

        // Désactiver les contraintes de clés étrangères
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');

        DB::table('user_role')->truncate();
        DB::table('roles')->truncate();

        // Réactiver les contraintes
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');

        foreach ($roles as $role) {
            \Asnec\Referentiels\App\Models\Role::create($role);
        }

        return true;
    }

    private function generatePersonnesForAgents(): bool
    {
        // Désactiver les contraintes de clés étrangères
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');

        DB::table('agents')->truncate();
        DB::table('personnes')->truncate();

        // Réactiver les contraintes
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');

        $personnes = [
            // Administrateurs
            ['nom' => 'KOUASSI', 'prenom' => 'Jean-Baptiste', 'sexe' => 'M', 'date_naissance' => '1980-05-15', 'lieu_naissance' => 'Abidjan', 'nationnalite' => 'Ivoirienne', 'etat_civil' => 'Marié(e)', 'groupe_sanguin' => 'O+', 'statut_vie' => 'en vie'],
            ['nom' => 'YAO', 'prenom' => 'Emmanuel', 'sexe' => 'M', 'date_naissance' => '1982-08-22', 'lieu_naissance' => 'Abidjan', 'nationnalite' => 'Ivoirienne', 'etat_civil' => 'Marié(e)', 'groupe_sanguin' => 'A+', 'statut_vie' => 'en vie'],
            ['nom' => 'N\'GUESSAN', 'prenom' => 'Marie', 'sexe' => 'F', 'date_naissance' => '1985-03-10', 'lieu_naissance' => 'Abidjan', 'nationnalite' => 'Ivoirienne', 'etat_civil' => 'Marié(e)', 'groupe_sanguin' => 'B+', 'statut_vie' => 'en vie'],

            // Réceptionnistes
            ['nom' => 'KONAN', 'prenom' => 'Clarisse', 'sexe' => 'F', 'date_naissance' => '1992-07-18', 'lieu_naissance' => 'Abidjan', 'nationnalite' => 'Ivoirienne', 'etat_civil' => 'Célibataire', 'groupe_sanguin' => 'O+', 'statut_vie' => 'en vie'],
            ['nom' => 'AYA', 'prenom' => 'Prisca', 'sexe' => 'F', 'date_naissance' => '1993-11-25', 'lieu_naissance' => 'Abidjan', 'nationnalite' => 'Ivoirienne', 'etat_civil' => 'Célibataire', 'groupe_sanguin' => 'A+', 'statut_vie' => 'en vie'],
            ['nom' => 'AKISSI', 'prenom' => 'Rachel', 'sexe' => 'F', 'date_naissance' => '1991-04-30', 'lieu_naissance' => 'Abidjan', 'nationnalite' => 'Ivoirienne', 'etat_civil' => 'Marié(e)', 'groupe_sanguin' => 'B+', 'statut_vie' => 'en vie'],

            // Médecins
            ['nom' => 'TOURE', 'prenom' => 'Serge', 'sexe' => 'M', 'date_naissance' => '1975-06-20', 'lieu_naissance' => 'Abidjan', 'nationnalite' => 'Ivoirienne', 'etat_civil' => 'Marié(e)', 'groupe_sanguin' => 'A+', 'statut_vie' => 'en vie'],
            ['nom' => 'DIALLO', 'prenom' => 'Ange', 'sexe' => 'M', 'date_naissance' => '1978-09-12', 'lieu_naissance' => 'Abidjan', 'nationnalite' => 'Ivoirienne', 'etat_civil' => 'Marié(e)', 'groupe_sanguin' => 'O+', 'statut_vie' => 'en vie'],
            ['nom' => 'BAMBA', 'prenom' => 'Christian', 'sexe' => 'M', 'date_naissance' => '1980-01-15', 'lieu_naissance' => 'Abidjan', 'nationnalite' => 'Ivoirienne', 'etat_civil' => 'Marié(e)', 'groupe_sanguin' => 'AB+', 'statut_vie' => 'en vie'],
            ['nom' => 'AMENAN', 'prenom' => 'Estelle', 'sexe' => 'F', 'date_naissance' => '1983-12-08', 'lieu_naissance' => 'Abidjan', 'nationnalite' => 'Ivoirienne', 'etat_civil' => 'Marié(e)', 'groupe_sanguin' => 'A+', 'statut_vie' => 'en vie'],
            ['nom' => 'OUATTARA', 'prenom' => 'Ibrahim', 'sexe' => 'M', 'date_naissance' => '1977-04-25', 'lieu_naissance' => 'Abidjan', 'nationnalite' => 'Ivoirienne', 'etat_civil' => 'Marié(e)', 'groupe_sanguin' => 'O+', 'statut_vie' => 'en vie'],

            // Infirmiers
            ['nom' => 'KOFFI', 'prenom' => 'Martin', 'sexe' => 'M', 'date_naissance' => '1988-03-14', 'lieu_naissance' => 'Abidjan', 'nationnalite' => 'Ivoirienne', 'etat_civil' => 'Marié(e)', 'groupe_sanguin' => 'B+', 'statut_vie' => 'en vie'],
            ['nom' => 'ADJOUA', 'prenom' => 'Florence', 'sexe' => 'F', 'date_naissance' => '1990-07-22', 'lieu_naissance' => 'Abidjan', 'nationnalite' => 'Ivoirienne', 'etat_civil' => 'Célibataire', 'groupe_sanguin' => 'O+', 'statut_vie' => 'en vie'],
            ['nom' => 'TRAORE', 'prenom' => 'Mamadou', 'sexe' => 'M', 'date_naissance' => '1987-11-30', 'lieu_naissance' => 'Abidjan', 'nationnalite' => 'Ivoirienne', 'etat_civil' => 'Marié(e)', 'groupe_sanguin' => 'A+', 'statut_vie' => 'en vie'],

            // Techniciens labo
            ['nom' => 'AFFOUE', 'prenom' => 'Sandrine', 'sexe' => 'F', 'date_naissance' => '1989-05-18', 'lieu_naissance' => 'Abidjan', 'nationnalite' => 'Ivoirienne', 'etat_civil' => 'Célibataire', 'groupe_sanguin' => 'A+', 'statut_vie' => 'en vie'],
            ['nom' => 'MARIAM', 'prenom' => 'Fatou', 'sexe' => 'F', 'date_naissance' => '1991-09-12', 'lieu_naissance' => 'Abidjan', 'nationnalite' => 'Ivoirienne', 'etat_civil' => 'Marié(e)', 'groupe_sanguin' => 'O+', 'statut_vie' => 'en vie'],

            // Autres
            ['nom' => 'SEE', 'prenom' => 'Serges', 'sexe' => 'M', 'date_naissance' => '1986-02-20', 'lieu_naissance' => 'Abidjan', 'nationnalite' => 'Ivoirienne', 'etat_civil' => 'Marié(e)', 'groupe_sanguin' => 'B+', 'statut_vie' => 'en vie'],
            ['nom' => 'KONE', 'prenom' => 'Lassina', 'sexe' => 'M', 'date_naissance' => '1984-10-05', 'lieu_naissance' => 'Abidjan', 'nationnalite' => 'Ivoirienne', 'etat_civil' => 'Marié(e)', 'groupe_sanguin' => 'O+', 'statut_vie' => 'en vie'],
            ['nom' => 'AISSATOU', 'prenom' => 'Kadi', 'sexe' => 'F', 'date_naissance' => '1992-12-15', 'lieu_naissance' => 'Abidjan', 'nationnalite' => 'Ivoirienne', 'etat_civil' => 'Célibataire', 'groupe_sanguin' => 'A+', 'statut_vie' => 'en vie'],
            ['nom' => 'COULIBALY', 'prenom' => 'David', 'sexe' => 'M', 'date_naissance' => '1979-06-28', 'lieu_naissance' => 'Abidjan', 'nationnalite' => 'Ivoirienne', 'etat_civil' => 'Marié(e)', 'groupe_sanguin' => 'AB+', 'statut_vie' => 'en vie'],
        ];

        foreach ($personnes as $personne) {
            \App\Models\Personne::create($personne);
        }

        return true;
    }

    private function generateAgents(): bool
    {
        for ($i = 1; $i <= 20; $i++) {
            \App\Models\Agent::create([
                'personne_id' => $i,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return true;
    }

    private function generateUsers(): bool
    {
        // Désactiver les contraintes de clés étrangères
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');

        DB::table('users')->truncate();

        // Réactiver les contraintes
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');

        $users = [
            ['username' => 'admin.system', 'email' => 'admin.system@asnec-clinic.ci', 'agent_id' => 1],
            ['username' => 'admin.health', 'email' => 'admin.health@asnec-clinic.ci', 'agent_id' => 2],
            ['username' => 'admin.compta', 'email' => 'admin.compta@asnec-clinic.ci', 'agent_id' => 3],
            ['username' => 'receptionniste1', 'email' => 'c.konan@asnec-clinic.ci', 'agent_id' => 4],
            ['username' => 'receptionniste2', 'email' => 'p.aya@asnec-clinic.ci', 'agent_id' => 5],
            ['username' => 'receptionniste.labo', 'email' => 'r.akissi@asnec-clinic.ci', 'agent_id' => 6],
            ['username' => 'dr.generaliste1', 'email' => 'dr.generaliste1@asnec-clinic.ci', 'agent_id' => 7],
            ['username' => 'dr.generaliste2', 'email' => 'dr.generaliste2@asnec-clinic.ci', 'agent_id' => 8],
            ['username' => 'dr.pediatre', 'email' => 'dr.pediatre@asnec-clinic.ci', 'agent_id' => 9],
            ['username' => 'dr.gynecologue', 'email' => 'dr.gynecologue@asnec-clinic.ci', 'agent_id' => 10],
            ['username' => 'dr.chirurgien', 'email' => 'dr.chirurgien@asnec-clinic.ci', 'agent_id' => 11],
            ['username' => 'infirmier1', 'email' => 'infirmier1@asnec-clinic.ci', 'agent_id' => 12],
            ['username' => 'infirmier2', 'email' => 'infirmier2@asnec-clinic.ci', 'agent_id' => 13],
            ['username' => 'infirmier3', 'email' => 'infirmier3@asnec-clinic.ci', 'agent_id' => 14],
            ['username' => 'technicien.labo1', 'email' => 'technicien.labo1@asnec-clinic.ci', 'agent_id' => 15],
            ['username' => 'technicien.labo2', 'email' => 'technicien.labo2@asnec-clinic.ci', 'agent_id' => 16],
            ['username' => 'logisticien', 'email' => 'logisticien@asnec-clinic.ci', 'agent_id' => 17],
            ['username' => 'maintenancier', 'email' => 'maintenancier@asnec-clinic.ci', 'agent_id' => 18],
            ['username' => 'commercial', 'email' => 'commercial@asnec-clinic.ci', 'agent_id' => 19],
            ['username' => 'admin.entreprise', 'email' => 'admin.entreprise@asnec-clinic.ci', 'agent_id' => 20],
        ];

        foreach ($users as $userData) {
            \Asnec\Users\App\Models\User::create([
                'username' => $userData['username'],
                'email' => $userData['email'],
                'email_verified_at' => now(),
                'password' => Hash::make('Asnec@2025'),
                'pin' => Hash::make('1234'),
                'agent_id' => $userData['agent_id'],
                'remember_token' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return true;
    }

    private function assignRolesToUsers(): bool
    {
        DB::table('user_role')->truncate();

        $assignments = [
            1 => 3,   // admin.system -> System
            2 => 6,   // admin.health -> Admin-Health
            3 => 12,  // admin.compta -> Admin-Comptable
            4 => 9,   // receptionniste1 -> Receptionniste-Health
            5 => 9,   // receptionniste2 -> Receptionniste-Health
            6 => 10,  // receptionniste.labo -> Receptionniste-Labo
            7 => 11,  // dr.generaliste1 -> Consultation-Generale
            8 => 11,  // dr.generaliste2 -> Consultation-Generale
            9 => 11,  // dr.pediatre -> Consultation-Generale
            10 => 11, // dr.gynecologue -> Consultation-Generale
            11 => 11, // dr.chirurgien -> Consultation-Generale
            12 => 9,  // infirmier1 -> Receptionniste-Health
            13 => 9,  // infirmier2 -> Receptionniste-Health
            14 => 9,  // infirmier3 -> Receptionniste-Health
            15 => 5,  // technicien.labo1 -> Admin-Labo
            16 => 5,  // technicien.labo2 -> Admin-Labo
            17 => 8,  // logisticien -> Logisticien
            18 => 7,  // maintenancier -> Maintenancier
            19 => 2,  // commercial -> Commercial
            20 => 4,  // admin.entreprise -> Admin-Entreprise
        ];

        foreach ($assignments as $userId => $roleId) {
            DB::table('user_role')->insert([
                'user_id' => $userId,
                'role_id' => $roleId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return true;
    }

    private function assignPermissionsToRoles(): bool
    {
        DB::table('role_permission')->truncate();

        // System (ID: 3) -> TOUTES les permissions
        $allPermissions = \Asnec\Referentiels\App\Models\Permission::pluck('id')->toArray();
        $systemRole = \Asnec\Referentiels\App\Models\Role::find(3);
        if ($systemRole) {
            $systemRole->permissions()->sync($allPermissions);
        }

        // Admin-Health (ID: 6)
        $adminHealthPermissions = [1,2,3,4,5,6,7,8,9,10,11,12,24];
        $adminHealthRole = \Asnec\Referentiels\App\Models\Role::find(6);
        if ($adminHealthRole) {
            $adminHealthRole->permissions()->sync($adminHealthPermissions);
        }

        // Consultation-Generale (ID: 11)
        $medecinsPermissions = [21,22];
        $medecinRole = \Asnec\Referentiels\App\Models\Role::find(11);
        if ($medecinRole) {
            $medecinRole->permissions()->sync($medecinsPermissions);
        }

        // Receptionniste-Health (ID: 9)
        $receptionPermissions = [7,8,12];
        $receptionRole = \Asnec\Referentiels\App\Models\Role::find(9);
        if ($receptionRole) {
            $receptionRole->permissions()->sync($receptionPermissions);
        }

        // Admin-Comptable (ID: 12)
        $comptablePermissions = [1,2,7,8,12,21];
        $comptableRole = \Asnec\Referentiels\App\Models\Role::find(12);
        if ($comptableRole) {
            $comptableRole->permissions()->sync($comptablePermissions);
        }

        return true;
    }

    private function generateDepartments(): void
    {
        $this->call('departments:generate', [
            '--force' => true,
        ]);

        // Affecter les agents aux départements après création
        $this->info('   → Affectation des agents aux départements...');
        $this->assignAgentsToDepartments();
        $this->info('   ✅ Agents affectés aux départements');
    }

    private function assignAgentsToDepartments(): bool
    {
        DB::table('agent_department')->truncate();

        $serviceAccueil = \Asnec\Referentiels\App\Models\Department::where('code_department_sys', 'ACC')->first();
        $serviceMedecine = \Asnec\Referentiels\App\Models\Department::where('code_department_sys', 'MED-GEN')->first();
        $serviceGyneco = \Asnec\Referentiels\App\Models\Department::where('code_department_sys', 'HOSP-GYN')->first();
        $serviceChirurgie = \Asnec\Referentiels\App\Models\Department::where('code_department_sys', 'CHIR-GEN')->first();
        $serviceSoinsIntensifs = \Asnec\Referentiels\App\Models\Department::where('code_department_sys', 'SOINS-INT')->first();
        $serviceUrgence = \Asnec\Referentiels\App\Models\Department::where('code_department_sys', 'ACC-URG')->first();

        $affectations = [
            // Admin Health -> Service Médecine
            ['agent_id' => 2, 'department_id' => $serviceMedecine?->id, 'start_date' => now()->subMonths(12)],
            // Réceptionnistes -> Service Accueil
            ['agent_id' => 4, 'department_id' => $serviceAccueil?->id, 'start_date' => now()->subMonths(8)],
            ['agent_id' => 5, 'department_id' => $serviceAccueil?->id, 'start_date' => now()->subMonths(6)],
            // Médecins généralistes -> Service Médecine
            ['agent_id' => 7, 'department_id' => $serviceMedecine?->id, 'start_date' => now()->subMonths(24)],
            ['agent_id' => 8, 'department_id' => $serviceMedecine?->id, 'start_date' => now()->subMonths(18)],
            ['agent_id' => 9, 'department_id' => $serviceMedecine?->id, 'start_date' => now()->subMonths(12)],
            // Gynécologue -> Service Gynéco
            ['agent_id' => 10, 'department_id' => $serviceGyneco?->id, 'start_date' => now()->subMonths(36)],
            // Chirurgien -> Service Chirurgie
            ['agent_id' => 11, 'department_id' => $serviceChirurgie?->id, 'start_date' => now()->subMonths(48)],
            // Infirmiers -> Services divers
            ['agent_id' => 12, 'department_id' => $serviceSoinsIntensifs?->id, 'start_date' => now()->subMonths(10)],
            ['agent_id' => 13, 'department_id' => $serviceUrgence?->id, 'start_date' => now()->subMonths(8)],
            ['agent_id' => 14, 'department_id' => $serviceMedecine?->id, 'start_date' => now()->subMonths(6)],
        ];

        foreach ($affectations as $affectation) {
            if ($affectation['department_id']) {
                DB::table('agent_department')->insert([
                    'agent_id' => $affectation['agent_id'],
                    'department_id' => $affectation['department_id'],
                    'start_date' => $affectation['start_date'],
                    'end_date' => null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        return true;
    }

    private function generatePrestationsAndTarifs(): void
    {
        $this->call('categories-prestations:generate', [
            '--prestations' => 100,
            '--force' => true,
        ]);
    }

    private function generateMedicalReferences(): void
    {
        $this->call('medical:generate', [
            '--force' => true,
        ]);
    }

    private function generateAssistantConsultations(): void
    {
        $this->call('assistant-consultations:generate', [
            '--count' => 5,
            '--force' => true,
        ]);
    }

    private function generatePatients(): void
    {
        // Générer les professions d'abord
        $this->info('   → Génération des professions...');
        $this->generateProfessions();
        $this->info('   ✅ Professions créées');

        $this->call('patients:generate', [
            '--count' => 15,
            '--force' => true,
        ]);
    }

    private function generateProfessions(): bool
    {
        $professions = [
            ['name' => 'Informaticien', 'slug' => 'Informaticien'],
            ['name' => 'Infirmier', 'slug' => 'Infirmier'],
            ['name' => 'Médecin', 'slug' => 'Medecin'],
            ['name' => 'Pharmacien', 'slug' => 'Pharmacien'],
            ['name' => 'Sage-femme', 'slug' => 'Sage-femme'],
            ['name' => 'Technicien de laboratoire', 'slug' => 'Technicien-de-laboratoire'],
            ['name' => 'Agent de force publique', 'slug' => 'Agent-de-force-publique'],
            ['name' => 'Enseignant', 'slug' => 'Enseignant'],
            ['name' => 'Commerçant', 'slug' => 'Commercant'],
            ['name' => 'Agriculteur', 'slug' => 'Agriculteur'],
            ['name' => 'Artisan', 'slug' => 'Artisan'],
            ['name' => 'Fonctionnaire', 'slug' => 'Fonctionnaire'],
            ['name' => 'Étudiant', 'slug' => 'Etudiant'],
            ['name' => 'Sans emploi', 'slug' => 'Sans-emploi'],
            ['name' => 'Retraité', 'slug' => 'Retraite'],
        ];

        foreach ($professions as $profession) {
            \Asnec\Referentiels\App\Models\Profession::updateOrCreate(
                ['slug' => $profession['slug']],
                $profession
            );
        }

        return true;
    }

    private function generateReceptions(): void
    {
        $this->call('receptions:generate', [
            '--count' => 15,
            '--force' => true,
        ]);
    }

    private function generateRendezVous(): void
    {
        $this->call('rendezvous:generate', [
            '--count' => 10,
            '--force' => true,
        ]);
    }

    private function generateConsultations(): void
    {
        $this->call('consultations:generate', [
            '--count' => 15,
            '--force' => true,
        ]);
    }

    private function displaySuccessMessage(int $duration): void
    {
        $this->newLine();
        $this->info('━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━');
        $this->info('✅ GÉNÉRATION TERMINÉE AVEC SUCCÈS !');
        $this->info('━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━');
        $this->newLine();

        $this->info("⏱️  Durée totale: {$duration} secondes");
        $this->newLine();

        $this->info('📊 RÉSUMÉ DES DONNÉES GÉNÉRÉES:');
        $this->info('   • Permissions: ' . \Asnec\Referentiels\App\Models\Permission::count());
        $this->info('   • Rôles: ' . \Asnec\Referentiels\App\Models\Role::count());
        $this->info('   • Utilisateurs: ' . \Asnec\Users\App\Models\User::count());
        $this->info('   • Agents: ' . \App\Models\Agent::count());
        $this->info('   • Départements: ' . \Asnec\Referentiels\App\Models\Department::count());
        $this->info('   • Prestations: ' . \Asnec\Referentiels\App\Models\Prestation::count());
        $this->info('   • Pathologies: ' . \Asnec\Referentiels\App\Models\Pathologie::count());
        $this->info('   • Symptômes: ' . \Asnec\Referentiels\App\Models\Symptome::count());
        $this->info('   • Plaintes: ' . \Asnec\Referentiels\App\Models\Plainte::count());
        $this->info('   • Assistants Consultation: ' . \Asnec\Referentiels\App\Models\AssistantConsultation::count());
        $this->info('   • Patients: ' . \Asnec\Raa\App\Models\Patient::count());
        $this->info('   • Réceptions: ' . \Asnec\Raa\App\Models\Reception::count());
        $this->info('   • Rendez-vous: ' . \Asnec\Raa\App\Models\RendezVous::count());
        $this->info('   • Consultations: ' . \Asnec\Consultations\App\Models\Consultation::count());
        $this->newLine();

        $this->info('🔐 COMPTES DE DÉMONSTRATION:');
        $this->table(
            ['Compte', 'Login', 'Mot de passe', 'PIN'],
            [
                ['Super Admin', 'admin.system', 'Asnec@2025', '1234'],
                ['Médecin', 'dr.generaliste1', 'Asnec@2025', '1234'],
                ['Réceptionniste', 'receptionniste1', 'Asnec@2025', '1234'],
                ['Admin Santé', 'admin.health', 'Asnec@2025', '1234'],
            ]
        );
        $this->newLine();

        $this->info('✅ Le système est prêt pour la démonstration aux professionnels de santé !');
        $this->newLine();
    }
}
