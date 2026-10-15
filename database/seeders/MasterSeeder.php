<?php

namespace Database\Seeders;

use Asnec\Tenants\Database\Seeders\TenantsSeeder;
use Illuminate\Database\Seeder;

/**
 * Seeder principal pour la base master.
 * Appeler avec : php artisan db:seed --class="Database\Seeders\MasterSeeder" --database=master
 */
class MasterSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            TenantsSeeder::class,
            PaysSeeder::class,
        ]);
    }
}
