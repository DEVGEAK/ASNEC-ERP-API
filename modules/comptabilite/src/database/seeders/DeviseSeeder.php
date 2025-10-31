<?php

namespace Asnec\Comptabilite\Database\Seeders;

use Illuminate\Database\Seeder;
use Asnec\Comptabilite\App\Models\Devise;
use Illuminate\Support\Facades\DB;

class DeviseSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Vérifier si des devises existent déjà
        if (Devise::count() > 0) {
            $this->command->info('Des devises existent déjà. Seeder ignoré.');
            return;
        }

        $this->command->info('Création des devises...');

        $devises = [
            ['code' => 'XAF', 'name' => 'Franc CFA (BEAC)', 'actif' => true],
            ['code' => 'USD', 'name' => 'Dollar américain', 'actif' => true],
            ['code' => 'EUR', 'name' => 'Euro', 'actif' => true],
            ['code' => 'GBP', 'name' => 'Livre sterling', 'actif' => true],
            ['code' => 'CHF', 'name' => 'Franc suisse', 'actif' => false],
            ['code' => 'CAD', 'name' => 'Dollar canadien', 'actif' => false],
        ];

        foreach ($devises as $devise) {
            DB::table('devises')->insert(array_merge($devise, [
                'created_at' => now(),
                'updated_at' => now(),
            ]));
        }

        $this->command->info('✅ ' . count($devises) . ' devise(s) créée(s) avec succès !');
    }
}

