<?php

namespace Asnec\Referentiels\database\seeders;


use Asnec\Referentiels\App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $roles = [
            // Rôles système
            ['name' => 'System', 'description' => 'System', 'code_role_sys' => 'SYS-001'], // 1
            ['name' => 'Super Admin', 'description' => 'Super Admin', 'code_role_sys' => 'SUP-ADM'], // 2
            ['name' => 'Admin', 'description' => 'Admin', 'code_role_sys' => 'ADM-001'], // 3
            ['name' => 'User', 'description' => 'User', 'code_role_sys' => 'USR-001'],  // 4

            // Rôles principaux
            ['name' => 'Ordonnateur', 'description' => 'Ordonnateur Principal - Directeur Général', 'code_role_sys' => 'ORD-PRI'], // 5
            ['name' => 'Financier', 'description' => 'Direction des Finances (DEF)', 'code_role_sys' => 'FIN-DIR'], // 6
            ['name' => 'Controleur', 'description' => 'Direction du Contrôle Budgétaire (DCB)', 'code_role_sys' => 'CTR-BUD'], // 7
            ['name' => 'Logisticien', 'description' => 'Direction Logistique et Approvisionnements (DLP)', 'code_role_sys' => 'LOG-DIR'], // 8
            ['name' => 'Comptable', 'description' => 'Agent Comptable Principal', 'code_role_sys' => 'CPT-PRI'], // 9

            // Rôles de services
            ['name' => 'Responsable Budget', 'description' => 'Service du Budget', 'code_role_sys' => 'BUD-RES'], // 10
            ['name' => 'Responsable Économie', 'description' => 'Service Économie', 'code_role_sys' => 'ECO-RES'], // 11
            ['name' => 'Depenses', 'description' => 'Service de la Dépense', 'code_role_sys' => 'DEP-SVC'], // 12
            ['name' => 'FondsEtValeurs', 'description' => 'Service Fonds et Valeurs', 'code_role_sys' => 'FDS-VAL'], // 13
            ['name' => 'Responsable Comptabilité', 'description' => 'Service de la Comptabilité', 'code_role_sys' => 'CPT-RES'], // 14
            ['name' => 'Pharmacien', 'description' => 'Responsable Service Pharmacie', 'code_role_sys' => 'PHA-RES'], // 15
            ['name' => 'Responsable Solde', 'description' => 'Service de la Solde', 'code_role_sys' => 'SOL-RES'], // 16
            ['name' => 'Informaticien', 'description' => 'Service Informatique', 'code_role_sys' => 'INF-SVC'], // 17

            // Rôles de direction secondaires
            ['name' => 'Directeur RH', 'description' => 'Direction des Ressources Humaines', 'code_role_sys' => 'RH-DIR'], // 18
            ['name' => 'Directeur Médical', 'description' => 'Direction Générale des Malades (DGM)', 'code_role_sys' => 'MED-DIR'], // 19

            // Rôles de contrôle et suivi
            ['name' => 'Fondé', 'description' => 'Fondé de pouvoir - Contrôleur des services', 'code_role_sys' => 'FON-POU'], // 20
            ['name' => 'Régisseur', 'description' => 'Régisseur de Caisse', 'code_role_sys' => 'REG-CAI'], // 21
            ['name' => 'Teneur de Compte', 'description' => 'Teneur de Compte', 'code_role_sys' => 'TEN-CPT'], // 22
            ['name' => 'Gestionnaire Crédit', 'description' => 'Gestionnaire de Crédit', 'code_role_sys' => 'GES-CRE'], // 23

            // Rôles opérationnels
            ['name' => 'Demandeur', 'description' => 'Service formulant une demande', 'code_role_sys' => 'DEM-SVC'], // 24
            ['name' => 'Chef Service Médical', 'description' => 'Chef de Service Médical', 'code_role_sys' => 'CHF-MED'], // 25
            ['name' => 'Chef Service Chirurgie', 'description' => 'Chef de Service Chirurgie', 'code_role_sys' => 'CHF-CHI'], // 26
            ['name' => 'Responsable Maintenance', 'description' => 'Responsable Maintenance', 'code_role_sys' => 'MAI-RES'], // 27
            ['name' => 'Responsable Sécurité', 'description' => 'Responsable Sécurité', 'code_role_sys' => 'SEC-RES'], // 28
            ['name' => 'Membre Comité Réception', 'description' => 'Membre du Comité de Réception', 'code_role_sys' => 'COM-REC'], // 29

            // Rôles supports
            ['name' => 'Secuuri', 'description' => 'Comptable', 'code_role_sys' => 'SEC-CPT'], // 30
            ['name' => 'Assistant', 'description' => 'Assistant administratif', 'code_role_sys' => 'ASS-ADM'], // 31
            ['name' => 'Auditeur', 'description' => 'Auditeur interne', 'code_role_sys' => 'AUD-INT'], // 32
        ];

        foreach ($roles as $role) {
            Role::create($role);
        }
    }
}
