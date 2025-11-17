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
            ['name' => 'Receptionniste', 'description' => 'Réceptionniste général', 'code_role_sys' => 'REC-GEN'], // 1
            ['name' => 'Commercial', 'description' => 'Responsable Commercial', 'code_role_sys' => 'COM-RES'], // 2
            ['name' => 'System', 'description' => 'Administrateur Système', 'code_role_sys' => 'SYS-ADM'], // 3
            ['name' => 'Admin-Entreprise', 'description' => 'Administrateur Entreprise', 'code_role_sys' => 'ADM-ENT'], // 4
            ['name' => 'Admin-Labo', 'description' => 'Administrateur Laboratoire', 'code_role_sys' => 'ADM-LAB'], // 5
            ['name' => 'Admin-Health', 'description' => 'Administrateur Santé', 'code_role_sys' => 'ADM-HLT'], // 6
            ['name' => 'Maintenancier', 'description' => 'Responsable Maintenance', 'code_role_sys' => 'MAI-RES'], // 7
            ['name' => 'Logisticien', 'description' => 'Responsable Logistique', 'code_role_sys' => 'LOG-RES'], // 8
            ['name' => 'Receptionniste-Health', 'description' => 'Réceptionniste Santé', 'code_role_sys' => 'REC-HLT'], // 9
            ['name' => 'Receptionniste-Labo', 'description' => 'Réceptionniste Laboratoire', 'code_role_sys' => 'REC-LAB'], // 10
            ['name' => 'Consultation-Generale', 'description' => 'Consultation Générale', 'code_role_sys' => 'CON-GEN'], // 11
            ['name' => 'Admin-Comptable', 'description' => 'Administrateur Comptable', 'code_role_sys' => 'ADM-CPT'], // 12,
            ['name' => 'Gestionnaire-Caisse-Health', 'description' => 'Gestionnaire de Caisse Santé', 'code_role_sys' => 'GCT-HLT'], // 13,
            ['name' => 'Vendeur', 'description' => 'Vendeur', 'code_role_sys' => 'VEN-RES'], // 14,
            ['name' => 'Comptable', 'description' => 'Comptable', 'code_role_sys' => 'CPT-RES'], // 15,

        ];

        foreach ($roles as $role) {
            Role::create($role);
        }
    }
}
