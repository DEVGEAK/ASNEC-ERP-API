<?php

namespace Asnec\Comptabilite\Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseComptabiliteSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            AccountAccountTypeSeeder::class,
            PermissionFactureSeeder::class,
            ModesReglementSeeder::class,
        ]);
    }
}
