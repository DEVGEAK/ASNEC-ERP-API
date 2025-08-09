<?php
namespace Asnec\Referentiels\database\seeders;
use Asnec\Referentiels\App\Models\Department;
use Illuminate\Database\Seeder;

class DepartementSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $departments = [
            // DIRECTIONS PRINCIPALES
            ["category_department_id"=> 1, 'name' => 'Direction Générale', 'description' => 'Direction Générale', 'type_department_id' => 4, 'status'=>true, 'code_department_sys' => 'DG'], // 1
            ["category_department_id"=> 1, 'name' => 'Direction Économique et Financière', 'description' => 'Direction des Finances (DEF)', 'type_department_id' => 4, 'status'=>true, 'code_department_sys' => 'DEF'], // 2
            ["category_department_id"=> 1, 'name' => 'Direction du Contrôle Budgétaire', 'description' => 'Direction du Contrôle Budgétaire (DCB)', 'type_department_id' => 4, 'status'=>true, 'code_department_sys' => 'DCB'], // 3
            ["category_department_id"=> 1, 'name' => 'Direction en charge de la Logistique et des Approvisionnements', 'description' => 'Direction Logistique (DLP)', 'type_department_id' => 4, 'status'=>true, 'code_department_sys' => 'DLP'], // 4
            ["category_department_id"=> 1, 'name' => 'Direction en charge des Ressources Humaines', 'description' => 'Direction RH', 'type_department_id' => 4, 'status'=>true, 'code_department_sys' => 'DRH'], // 5
            ["category_department_id"=> 1, 'name' => 'Direction de la Gestion des Malades', 'description' => 'Direction Générale des Malades (DGM)', 'type_department_id' => 4, 'status'=>true, 'code_department_sys' => 'DGM'], // 6

            // SERVICES FINANCIERS (rattachés à la DEF)
            ["category_department_id"=> 1, 'name' => 'Service du Budget', 'description' => 'Service du Budget', 'type_department_id' => 1, 'status'=>true, 'parent_id'=>2, 'code_department_sys' => 'SBU'], // 7
            ["category_department_id"=> 1, 'name' => 'Service Économie', 'description' => 'Service Économie', 'type_department_id' => 1, 'status'=>true, 'parent_id'=>2, 'code_department_sys' => 'SEC'], // 8

            // AGENCE COMPTABLE (indépendante)
            ["category_department_id"=> 1, 'name' => 'Agence Comptable', 'description' => 'Agence Comptable', 'type_department_id' => 4, 'status'=>true, 'code_department_sys' => 'AC'], // 9
            ["category_department_id"=> 1, 'name' => 'Service de la Comptabilité', 'description' => 'Service de la Comptabilité', 'type_department_id' => 1, 'status'=>true, 'parent_id'=>9, 'code_department_sys' => 'SCO'], // 10
            ["category_department_id"=> 1, 'name' => 'Service du Compte de Gestion', 'description' => 'Service du Compte de Gestion', 'type_department_id' => 1, 'status'=>true, 'parent_id'=>9, 'code_department_sys' => 'SCG'], // 11
            ["category_department_id"=> 1, 'name' => 'Service de la Dépense', 'description' => 'Service de la Dépense', 'type_department_id' => 1, 'status'=>true, 'parent_id'=>9, 'code_department_sys' => 'SDE'], // 12
            ["category_department_id"=> 1, 'name' => 'Service Fonds et Valeurs', 'description' => 'Service Fonds et Valeurs', 'type_department_id' => 1, 'status'=>true, 'parent_id'=>9, 'code_department_sys' => 'SFV'], // 13

            // SERVICES OPÉRATIONNELS
            ["category_department_id"=> 1, 'name' => 'Service Pharmacie', 'description' => 'Service Pharmacie', 'type_department_id' => 1, 'status'=>true, 'code_department_sys' => 'SPH'], // 14
            ["category_department_id"=> 1, 'name' => 'Service de la Solde', 'description' => 'Service de la Solde', 'type_department_id' => 1, 'status'=>true, 'parent_id'=>5, 'code_department_sys' => 'SSO'], // 15
            ["category_department_id"=> 1, 'name' => 'Service Informatique', 'description' => 'Service Informatique', 'type_department_id' => 1, 'status'=>true, 'code_department_sys' => 'SIT'], // 16

            // SERVICES SUPPORTS
            ["category_department_id"=> 1, 'name' => 'Secrétariat Direction Générale', 'description' => 'Secrétariat DG', 'type_department_id' => 1, 'status'=>true, 'parent_id'=>1, 'code_department_sys' => 'SDG'], // 17
            ["category_department_id"=> 1, 'name' => 'Gestion de Crédit', 'description' => 'Gestionnaire de Crédit', 'type_department_id' => 1, 'status'=>true, 'code_department_sys' => 'GCR'], // 18

            // SERVICES MÉDICAUX (rattachés à la DGM)
            ["category_department_id"=> 1, 'name' => 'Service Médecine', 'description' => 'Service Médecine', 'type_department_id' => 1, 'status'=>true, 'parent_id'=>6, 'code_department_sys' => 'SME'], // 19
            ["category_department_id"=> 1, 'name' => 'Service Chirurgie', 'description' => 'Service Chirurgie', 'type_department_id' => 1, 'status'=>true, 'parent_id'=>6, 'code_department_sys' => 'SCH'], // 20

            // SERVICES TECHNIQUES
            ["category_department_id"=> 1, 'name' => 'Service Maintenance', 'description' => 'Service Maintenance', 'type_department_id' => 1, 'status'=>true, 'code_department_sys' => 'SMA'], // 21
            ["category_department_id"=> 1, 'name' => 'Service Sécurité', 'description' => 'Service Sécurité', 'type_department_id' => 1, 'status'=>true, 'code_department_sys' => 'SSE'], // 22

            // COMITÉS ET ORGANES SPÉCIAUX
            ["category_department_id"=> 1, 'name' => 'Comité de Réception', 'description' => 'Comité de Réception', 'type_department_id' => 2, 'status'=>true, 'code_department_sys' => 'CRE'], // 23

            // FOURNISSEURS
            ["category_department_id"=> 1, 'name' => 'ASNEC-IT', 'description' => 'Services numeriques', 'adresse'=> '12 Rue MAZAR', 'telephone'=> '+242 06 685 72 57', 'type_department_id' => 3, 'status'=>true, 'code_department_sys' => 'ASIT'], // 24
            ["category_department_id"=> 1, 'name' => 'ETS SAPHIR - Inc', 'description' => 'Services bio-médicaux', 'adresse'=> '12 Rue MAZAR', 'telephone'=> '+242 06 685 72 57', 'type_department_id' => 3, 'status'=>true, 'code_department_sys' => 'SAPH'], // 25
            ["category_department_id"=> 1, 'name' => 'CAMEPS', 'description' => 'Centrale Achats produits pharmaceutiques', 'adresse'=> '12 Rue MAZAR', 'telephone'=> '+242 06 685 72 57', 'type_department_id' => 3, 'status'=>true, 'code_department_sys' => 'CAME'], // 26
        ];

        foreach ($departments as $department) {
            Department::create($department);
        }
    }
}
