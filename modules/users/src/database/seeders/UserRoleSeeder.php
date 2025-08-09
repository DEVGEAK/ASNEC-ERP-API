<?php

namespace Asnec\Users\database\seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class UserRoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $user_role = [
            // Développeur/Admin - Accès système complet
            ['user_id' => 1, 'role_id' => 1], // DevProsper - System
            ['user_id' => 1, 'role_id' => 2], // DevProsper - Super Admin
            ['user_id' => 1, 'role_id' => 5], // DevProsper - Ordonnateur (pour tests)
            ['user_id' => 1, 'role_id' => 6], // DevProsper - Financier (pour tests)
            ['user_id' => 1, 'role_id' => 7], // DevProsper - Contrôleur (pour tests)
            ['user_id' => 1, 'role_id' => 8], // DevProsper - Logisticien (pour tests)
            
            // Direction Générale
            ['user_id' => 2, 'role_id' => 5], // DGCompte - Ordonnateur
            ['user_id' => 2, 'role_id' => 3], // DGCompte - Admin
            
            // Direction des Finances (DEF)
            ['user_id' => 3, 'role_id' => 6], // DEFCompte - Financier
            ['user_id' => 3, 'role_id' => 4], // DEFCompte - User
            
            // Direction du Contrôle Budgétaire (DCB)
            ['user_id' => 4, 'role_id' => 7], // DCBCompte - Contrôleur
            ['user_id' => 4, 'role_id' => 4], // DCBCompte - User
            
            // Direction Logistique et Approvisionnements (DLP)
            ['user_id' => 5, 'role_id' => 8], // DLPCompte - Logisticien
            ['user_id' => 5, 'role_id' => 4], // DLPCompte - User
            
            // Direction des Ressources Humaines
            ['user_id' => 6, 'role_id' => 18], // DRHCompte - Directeur RH
            ['user_id' => 6, 'role_id' => 4], // DRHCompte - User
            
            // Direction Générale des Malades
            ['user_id' => 7, 'role_id' => 19], // DGMCompte - Directeur Médical
            ['user_id' => 7, 'role_id' => 4], // DGMCompte - User
            
            // Service Budget
            ['user_id' => 8, 'role_id' => 10], // ServiceBudgetCompte - Responsable Budget
            ['user_id' => 8, 'role_id' => 4], // ServiceBudgetCompte - User
            
            // Service Économie
            ['user_id' => 9, 'role_id' => 11], // ServiceEconomieCompte - Responsable Économie
            ['user_id' => 9, 'role_id' => 4], // ServiceEconomieCompte - User
            
            // Agent Comptable
            ['user_id' => 10, 'role_id' => 9], // AgentComptableCompte - Agent Comptable
            ['user_id' => 10, 'role_id' => 4], // AgentComptableCompte - User
            
            // Service Dépense
            ['user_id' => 11, 'role_id' => 12], // ServiceDepenseCompte - Responsable Dépenses
            ['user_id' => 11, 'role_id' => 4], // ServiceDepenseCompte - User
            
            // Service Fonds et Valeurs
            ['user_id' => 12, 'role_id' => 13], // ServiceFondsValeursCompte - Responsable Fonds et Valeurs
            ['user_id' => 12, 'role_id' => 4], // ServiceFondsValeursCompte - User
            
            // Service Comptabilité
            ['user_id' => 13, 'role_id' => 14], // ServiceComptabiliteCompte - Responsable Comptabilité
            ['user_id' => 13, 'role_id' => 4], // ServiceComptabiliteCompte - User
            
            // Service Compte de Gestion
            ['user_id' => 14, 'role_id' => 14], // ServiceCompteGestionCompte - Responsable Comptabilité
            ['user_id' => 14, 'role_id' => 4], // ServiceCompteGestionCompte - User
            
            // Service Pharmacie
            ['user_id' => 15, 'role_id' => 15], // PharmacieCompte - Pharmacien
            ['user_id' => 15, 'role_id' => 4], // PharmacieCompte - User
            
            // Service Solde
            ['user_id' => 16, 'role_id' => 16], // ServiceSoldeCompte - Responsable Solde
            ['user_id' => 16, 'role_id' => 4], // ServiceSoldeCompte - User
            
            // Service Informatique
            ['user_id' => 17, 'role_id' => 17], // ServiceInformatiqueCompte - Informaticien
            ['user_id' => 17, 'role_id' => 4], // ServiceInformatiqueCompte - User
            
            // Gestionnaire de Crédit
            ['user_id' => 18, 'role_id' => 23], // GestionnaireCreditCompte - Gestionnaire Crédit
            ['user_id' => 18, 'role_id' => 4], // GestionnaireCreditCompte - User
            
            // Secrétariat DG
            ['user_id' => 19, 'role_id' => 30], // SecretariatDGCompte - Secrétaire
            ['user_id' => 19, 'role_id' => 4], // SecretariatDGCompte - User
            
            // Fondés (Contrôleurs)
            ['user_id' => 20, 'role_id' => 20], // Fonde1Compte - Fondé
            ['user_id' => 20, 'role_id' => 4], // Fonde1Compte - User
            ['user_id' => 21, 'role_id' => 20], // Fonde2Compte - Fondé
            ['user_id' => 21, 'role_id' => 4], // Fonde2Compte - User
            ['user_id' => 22, 'role_id' => 20], // Fonde3Compte - Fondé
            ['user_id' => 22, 'role_id' => 4], // Fonde3Compte - User
            
            // Régisseur
            ['user_id' => 23, 'role_id' => 21], // RegisseurCompte - Régisseur
            ['user_id' => 23, 'role_id' => 4], // RegisseurCompte - User
            
            // Comité de Réception
            ['user_id' => 24, 'role_id' => 29], // ComiteReceptionCompte - Membre Comité Réception
            ['user_id' => 24, 'role_id' => 4], // ComiteReceptionCompte - User
            
            // Teneurs de Compte
            ['user_id' => 25, 'role_id' => 22], // TeneurCompte1 - Teneur de Compte
            ['user_id' => 25, 'role_id' => 4], // TeneurCompte1 - User
            ['user_id' => 26, 'role_id' => 22], // TeneurCompte2 - Teneur de Compte
            ['user_id' => 26, 'role_id' => 4], // TeneurCompte2 - User
            
            // Services Demandeurs
            ['user_id' => 27, 'role_id' => 25], // ServiceMedecineCompte - Chef Service Médical
            ['user_id' => 27, 'role_id' => 24], // ServiceMedecineCompte - Service Demandeur
            ['user_id' => 27, 'role_id' => 4], // ServiceMedecineCompte - User
            
            ['user_id' => 28, 'role_id' => 26], // ServiceChirurgieCompte - Chef Service Chirurgie
            ['user_id' => 28, 'role_id' => 24], // ServiceChirurgieCompte - Service Demandeur
            ['user_id' => 28, 'role_id' => 4], // ServiceChirurgieCompte - User
            
            ['user_id' => 29, 'role_id' => 27], // ServiceMaintenanceCompte - Responsable Maintenance
            ['user_id' => 29, 'role_id' => 24], // ServiceMaintenanceCompte - Service Demandeur
            ['user_id' => 29, 'role_id' => 4], // ServiceMaintenanceCompte - User
            
            ['user_id' => 30, 'role_id' => 28], // ServiceSecuriteCompte - Responsable Sécurité
            ['user_id' => 30, 'role_id' => 24], // ServiceSecuriteCompte - Service Demandeur
            ['user_id' => 30, 'role_id' => 4], // ServiceSecuriteCompte - User
        ];

        foreach ($user_role as $data) {
            DB::table('user_role')->insert($data);
        }
    }
}