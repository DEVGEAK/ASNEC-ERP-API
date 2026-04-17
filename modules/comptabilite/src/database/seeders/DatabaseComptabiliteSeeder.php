<?php

namespace Asnec\Comptabilite\Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseComptabiliteSeeder extends Seeder
{
    public function run(): void
    {
        if (\Illuminate\Support\Facades\DB::connection()->getDatabaseName() === config('database.connections.master.database')) {
            return;
        }

        $this->call([
            AccountAccountTypeSeeder::class,
            PermissionFactureSeeder::class,
            ModesReglementSeeder::class,
        ]);
    }
}
