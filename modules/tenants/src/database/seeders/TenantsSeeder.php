<?php

namespace Asnec\Tenants\Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Point d'entrée unique pour les seeders du module Tenants.
 * C'est ce seeder qui est appelé depuis DatabaseSeeder — jamais les seeders individuels.
 */
class TenantsSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            CountrySeeder::class,
        ]);
    }
}