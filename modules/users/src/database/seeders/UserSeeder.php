<?php

namespace Asnec\Users\database\seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $users = [
            // Réceptionniste
            [
                'username' => 'receptionniste',
                'email' => 'receptionniste@asnec-it.com',
                'email_verified_at' => now(),
                'password' => Hash::make('password'),
                'pin' => Hash::make('123456'),
                'agent_id' => 1,
                'remember_token' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],

            // Commercial
            [
                'username' => 'commercial',
                'email' => 'commercial@asnec-it.com',
                'email_verified_at' => now(),
                'password' => Hash::make('password'),
                'pin' => Hash::make('123456'),
                'agent_id' => 2,
                'remember_token' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],

            // System
            [
                'username' => 'system',
                'email' => 'system@asnec-it.com',
                'email_verified_at' => now(),
                'password' => Hash::make('password'),
                'pin' => Hash::make('123456'),
                'agent_id' => 3,
                'remember_token' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],

            // Admin-Entreprise
            [
                'username' => 'admin-entreprise',
                'email' => 'admin.entreprise@asnec-it.com',
                'email_verified_at' => now(),
                'password' => Hash::make('password'),
                'pin' => Hash::make('123456'),
                'agent_id' => 4,
                'remember_token' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],

            // Admin-Labo
            [
                'username' => 'admin-labo',
                'email' => 'admin.labo@asnec-it.com',
                'email_verified_at' => now(),
                'password' => Hash::make('password'),
                'pin' => Hash::make('123456'),
                'agent_id' => 5,
                'remember_token' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],

            // Admin-Health
            [
                'username' => 'admin-health',
                'email' => 'admin.health@asnec-it.com',
                'email_verified_at' => now(),
                'password' => Hash::make('password'),
                'pin' => Hash::make('123456'),
                'agent_id' => 6,
                'remember_token' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],

            // Maintenancier
            [
                'username' => 'maintenancier',
                'email' => 'maintenancier@asnec-it.com',
                'email_verified_at' => now(),
                'password' => Hash::make('password'),
                'pin' => Hash::make('123456'),
                'agent_id' => 7,
                'remember_token' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],

            // Logisticien
            [
                'username' => 'logisticien',
                'email' => 'logisticien@asnec-it.com',
                'email_verified_at' => now(),
                'password' => Hash::make('password'),
                'pin' => Hash::make('123456'),
                'agent_id' => 8,
                'remember_token' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],

            // Réceptionniste-Health
            [
                'username' => 'receptionniste-health',
                'email' => 'receptionniste.health@asnec-it.com',
                'email_verified_at' => now(),
                'password' => Hash::make('password'),
                'pin' => Hash::make('123456'),
                'agent_id' => 9,
                'remember_token' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],

            // Réceptionniste-Labo
            [
                'username' => 'receptionniste-labo',
                'email' => 'receptionniste.labo@asnec-it.com',
                'email_verified_at' => now(),
                'password' => Hash::make('password'),
                'pin' => Hash::make('123456'),
                'agent_id' => 10,
                'remember_token' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],

            // Médecin-Généraliste
            [
                'username' => 'medecin-generaliste',
                'email' => 'medecin.generaliste@asnec-it.com',
                'email_verified_at' => now(),
                'password' => Hash::make('password'),
                'pin' => Hash::make('123456'),
                'agent_id' => 11,
                'remember_token' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],

            // Admin-Comptable
            [
                'username' => 'admin-comptable',
                'email' => 'admin.comptable@asnec-it.com',
                'email_verified_at' => now(),
                'password' => Hash::make('password'),
                'pin' => Hash::make('123456'),
                'agent_id' => 12,
                'remember_token' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],

            // Vendeur
            [
                'username' => 'vendeur',
                'email' => 'vendeur@asnec-it.com',
                'email_verified_at' => now(),
                'password' => Hash::make('password'),
                'pin' => Hash::make('123456'),
                'agent_id' => 13,
                'remember_token' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],

            // Comptable
            [
                'username' => 'comptable',
                'email' => 'comptable@asnec-it.com',
                'email_verified_at' => now(),
                'password' => Hash::make('password'),
                'pin' => Hash::make('123456'),
                'agent_id' => 14,
                'remember_token' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        ];

        foreach ($users as $user) {
            DB::table('users')->insert($user);
        }
    }
}
