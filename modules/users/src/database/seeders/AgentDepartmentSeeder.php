<?php
namespace Asnec\Users\database\seeders;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AgentDepartmentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $departemen_user = [
            // Développeur/Admin
            ['agent_id' => 1, 'department_id' => 16, 'start_date'=> "2024-08-04"], // DevProsper - Service Informatique
            
            // Directions principales
            ['agent_id' => 2, 'department_id' => 1, 'start_date'=> "2024-08-04"], // DG - Direction Générale
            ['agent_id' => 3, 'department_id' => 2, 'start_date'=> "2024-08-04"], // DEF - Direction Économique et Financière
            ['agent_id' => 4, 'department_id' => 3, 'start_date'=> "2024-08-04"], // DCB - Direction du Contrôle Budgétaire
            ['agent_id' => 5, 'department_id' => 4, 'start_date'=> "2024-08-04"], // DLP - Direction Logistique
            ['agent_id' => 6, 'department_id' => 5, 'start_date'=> "2024-08-04"], // DRH - Direction RH
            ['agent_id' => 7, 'department_id' => 6, 'start_date'=> "2024-08-04"], // DGM - Direction Gestion Malades
            
            // Services financiers
            ['agent_id' => 8, 'department_id' => 7, 'start_date'=> "2024-08-04"], // Service Budget
            ['agent_id' => 9, 'department_id' => 8, 'start_date'=> "2024-08-04"], // Service Économie
            
            // Agence comptable et ses services
            ['agent_id' => 10, 'department_id' => 9, 'start_date'=> "2024-08-04"], // Agent Comptable - Agence Comptable
            ['agent_id' => 11, 'department_id' => 12, 'start_date'=> "2024-08-04"], // Service Dépense
            ['agent_id' => 12, 'department_id' => 13, 'start_date'=> "2024-08-04"], // Service Fonds et Valeurs
            ['agent_id' => 13, 'department_id' => 10, 'start_date'=> "2024-08-04"], // Service Comptabilité
            ['agent_id' => 14, 'department_id' => 11, 'start_date'=> "2024-08-04"], // Service Compte de Gestion
            
            // Services opérationnels
            ['agent_id' => 15, 'department_id' => 14, 'start_date'=> "2024-08-04"], // Service Pharmacie
            ['agent_id' => 16, 'department_id' => 15, 'start_date'=> "2024-08-04"], // Service Solde
            ['agent_id' => 17, 'department_id' => 16, 'start_date'=> "2024-08-04"], // Service Informatique
            
            // Services supports
            ['agent_id' => 18, 'department_id' => 18, 'start_date'=> "2024-08-04"], // Gestionnaire Crédit
            ['agent_id' => 19, 'department_id' => 17, 'start_date'=> "2024-08-04"], // Secrétariat DG
            
            // Fondés (rattachés à l'Agence Comptable)
            ['agent_id' => 20, 'department_id' => 9, 'start_date'=> "2024-08-04"], // Fondé 1 - Agence Comptable
            ['agent_id' => 21, 'department_id' => 9, 'start_date'=> "2024-08-04"], // Fondé 2 - Agence Comptable
            ['agent_id' => 22, 'department_id' => 9, 'start_date'=> "2024-08-04"], // Fondé 3 - Agence Comptable
            
            // Régisseur (peut être rattaché à différents services selon les caisses)
            ['agent_id' => 23, 'department_id' => 13, 'start_date'=> "2024-08-04"], // Régisseur - Service Fonds et Valeurs
            
            // Comité de réception
            ['agent_id' => 24, 'department_id' => 23, 'start_date'=> "2024-08-04"], // Comité de Réception
            
            // Teneurs de compte (rattachés à la Comptabilité)
            ['agent_id' => 25, 'department_id' => 10, 'start_date'=> "2024-08-04"], // Teneur de Compte 1 - Service Comptabilité
            ['agent_id' => 26, 'department_id' => 10, 'start_date'=> "2024-08-04"], // Teneur de Compte 2 - Service Comptabilité
            
            // Services demandeurs médicaux
            ['agent_id' => 27, 'department_id' => 19, 'start_date'=> "2024-08-04"], // Service Médecine
            ['agent_id' => 28, 'department_id' => 20, 'start_date'=> "2024-08-04"], // Service Chirurgie
            
            // Services demandeurs techniques
            ['agent_id' => 29, 'department_id' => 21, 'start_date'=> "2024-08-04"], // Service Maintenance
            ['agent_id' => 30, 'department_id' => 22, 'start_date'=> "2024-08-04"], // Service Sécurité
        ];

        foreach ($departemen_user as $departemen) {
            DB::table('agent_department')->insert($departemen);
        }
    }
}
