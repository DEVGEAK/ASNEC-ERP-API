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
            ['name' => 'Direction Générale', 'description' => 'Direction Générale', 'status'=>true, 'code_department_sys' => 'DG'], // 1
            ['name' => 'Direction Économique et Financière', 'description' => 'Direction des Finances (DEF)', 'status'=>true, 'code_department_sys' => 'DEF'], // 2
            ['name' => 'Direction du Contrôle Budgétaire', 'description' => 'Direction du Contrôle Budgétaire (DCB)', 'status'=>true, 'code_department_sys' => 'DCB'], // 3
            ['name' => 'Direction en charge de la Logistique et des Approvisionnements', 'description' => 'Direction Logistique (DLP)', 'status'=>true, 'code_department_sys' => 'DLP'], // 4
            ['name' => 'Direction en charge des Ressources Humaines', 'description' => 'Direction RH', 'status'=>true, 'code_department_sys' => 'DRH'], // 5
            ['name' => 'Direction de la Gestion des Malades', 'description' => 'Direction Générale des Malades (DGM)', 'status'=>true, 'code_department_sys' => 'DGM'], // 6
        
            // SERVICES FINANCIERS (rattachés à la DEF)
            ['name' => 'Service du Budget', 'description' => 'Service du Budget', 'status'=>true, 'parent_id'=>2, 'code_department_sys' => 'SBU'], // 7
            ['name' => 'Service Économie', 'description' => 'Service Économie', 'status'=>true, 'parent_id'=>2, 'code_department_sys' => 'SEC'], // 8
        
            // AGENCE COMPTABLE (indépendante)
            ['name' => 'Agence Comptable', 'description' => 'Agence Comptable', 'status'=>true, 'code_department_sys' => 'AC'], // 9
            ['name' => 'Service de la Comptabilité', 'description' => 'Service de la Comptabilité', 'status'=>true, 'parent_id'=>9, 'code_department_sys' => 'SCO'], // 10
            ['name' => 'Service du Compte de Gestion', 'description' => 'Service du Compte de Gestion', 'status'=>true, 'parent_id'=>9, 'code_department_sys' => 'SCG'], // 11
            ['name' => 'Service de la Dépense', 'description' => 'Service de la Dépense', 'status'=>true, 'parent_id'=>9, 'code_department_sys' => 'SDE'], // 12
            ['name' => 'Service Fonds et Valeurs', 'description' => 'Service Fonds et Valeurs', 'status'=>true, 'parent_id'=>9, 'code_department_sys' => 'SFV'], // 13
        
            // SERVICES OPÉRATIONNELS
            ['name' => 'Service Pharmacie', 'description' => 'Service Pharmacie', 'status'=>true, 'code_department_sys' => 'SPH'], // 14
            ['name' => 'Service de la Solde', 'description' => 'Service de la Solde', 'status'=>true, 'parent_id'=>5, 'code_department_sys' => 'SSO'], // 15
            ['name' => 'Service Informatique', 'description' => 'Service Informatique', 'status'=>true, 'code_department_sys' => 'SIT'], // 16
        
            // SERVICES SUPPORTS
            ['name' => 'Secrétariat Direction Générale', 'description' => 'Secrétariat DG', 'status'=>true, 'parent_id'=>1, 'code_department_sys' => 'SDG'], // 17
            ['name' => 'Gestion de Crédit', 'description' => 'Gestionnaire de Crédit', 'status'=>true, 'code_department_sys' => 'GCR'], // 18
        
            // SERVICES MÉDICAUX (rattachés à la DGM)
            ['name' => 'Service Médecine', 'description' => 'Service Médecine', 'status'=>true, 'parent_id'=>6, 'code_department_sys' => 'SME'], // 19
            ['name' => 'Service Chirurgie', 'description' => 'Service Chirurgie', 'status'=>true, 'parent_id'=>6, 'code_department_sys' => 'SCH'], // 20
        
            // SERVICES TECHNIQUES
            ['name' => 'Service Maintenance', 'description' => 'Service Maintenance', 'status'=>true, 'code_department_sys' => 'SMA'], // 21
            ['name' => 'Service Sécurité', 'description' => 'Service Sécurité', 'status'=>true, 'code_department_sys' => 'SSE'], // 22
        
            // COMITÉS ET ORGANES SPÉCIAUX
            ['name' => 'Comité de Réception', 'description' => 'Comité de Réception', 'status'=>true, 'code_department_sys' => 'CRE'], // 23
        
            // FOURNISSEURS
            ['name' => 'ASNEC-IT', 'description' => 'Services numeriques', 'adresse'=> '12 Rue MAZAR', 'telephone'=> '+242 06 685 72 57', 'status'=>true, 'code_department_sys' => 'ASIT'], // 24
            ['name' => 'ETS SAPHIR - Inc', 'description' => 'Services bio-médicaux', 'adresse'=> '12 Rue MAZAR', 'telephone'=> '+242 06 685 72 57', 'status'=>true, 'code_department_sys' => 'SAPH'], // 25
            ['name' => 'CAMEPS', 'description' => 'Centrale Achats produits pharmaceutiques', 'adresse'=> '12 Rue MAZAR', 'telephone'=> '+242 06 685 72 57', 'status'=>true, 'code_department_sys' => 'CAME'], // 26
            
            // PARTENAIRES PRESCRIPTEURS
            ['name' => 'Cabinet Médical Dr. MOUKALA', 'description' => 'Cabinet de médecine générale', 'type' => 'PARTENAIRE_PRESCRIPTEUR', 'adresse'=> 'Avenue de l\'Indépendance', 'telephone'=> '+242 05 123 45 67', 'responsable_nom' => 'Dr. MOUKALA', 'responsable_telephone' => '+242 05 123 45 67', 'pourcentage_partenaire_pres' => 15, 'status'=>true, 'code_department_sys' => 'CMMK'], // 27
            ['name' => 'Clinique Saint-Joseph', 'description' => 'Clinique privée', 'type' => 'PARTENAIRE_PRESCRIPTEUR', 'adresse'=> 'Quartier Moukondo', 'telephone'=> '+242 05 234 56 78', 'responsable_nom' => 'Dr. NGOMA', 'responsable_telephone' => '+242 05 234 56 78', 'pourcentage_partenaire_pres' => 20, 'status'=>true, 'code_department_sys' => 'CSJ'], // 28
            ['name' => 'Centre de Santé de Talangaï', 'description' => 'Centre de santé communautaire', 'type' => 'PARTENAIRE_PRESCRIPTEUR', 'adresse'=> 'Talangaï', 'telephone'=> '+242 05 345 67 89', 'responsable_nom' => 'Dr. KIMBEMBE', 'responsable_telephone' => '+242 05 345 67 89', 'pourcentage_partenaire_pres' => 10, 'status'=>true, 'code_department_sys' => 'CST'], // 29
        ];

        foreach ($departments as $department) {
            Department::create($department);
        }
    }
}
