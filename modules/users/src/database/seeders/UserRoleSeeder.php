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
            // Réceptionniste
            ['user_id' => 1, 'role_id' => 1], // receptionniste - Receptionniste

            // Commercial
            ['user_id' => 2, 'role_id' => 2], // commercial - Commercial

            // System
            ['user_id' => 3, 'role_id' => 3], // system - System

            // Admin-Entreprise
            ['user_id' => 4, 'role_id' => 4], // admin-entreprise - Admin-Entreprise

            // Admin-Labo
            ['user_id' => 5, 'role_id' => 5], // admin-labo - Admin-Labo

            // Admin-Health
            ['user_id' => 6, 'role_id' => 6], // admin-health - Admin-Health

            // Maintenancier
            ['user_id' => 7, 'role_id' => 7], // maintenancier - Maintenancier

            // Logisticien
            ['user_id' => 8, 'role_id' => 8], // logisticien - Logisticien

            // Réceptionniste-Health
            ['user_id' => 9, 'role_id' => 9], // receptionniste-health - Receptionniste-Health

            // Réceptionniste-Labo
            ['user_id' => 10, 'role_id' => 10], // receptionniste-labo - Receptionniste-Labo

            // Médecin-Généraliste
            ['user_id' => 11, 'role_id' => 11], // medecin-generaliste - Medecin-Generaliste

            // Admin-Comptable
            ['user_id' => 12, 'role_id' => 12], // admin-comptable - Admin-Comptable

            // Vendeur
            ['user_id' => 13, 'role_id' => 14], // vendeur - Vendeur

            // Comptable
            ['user_id' => 14, 'role_id' => 15], // comptable - Comptable
        ];

        foreach ($user_role as $data) {
            DB::table('user_role')->insert($data);
        }
    }
}