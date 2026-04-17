<?php

namespace Asnec\Stocks\database\seeders;

use Illuminate\Database\Seeder;

class DatabaseStocksSeeder extends Seeder
{
    public function run(): void
    {
        if (\Illuminate\Support\Facades\DB::connection()->getDatabaseName() === config('database.connections.master.database')) {
            return;
        }

        $this->call([
            CategoriePrestationSeeder::class,
            AssignComptesComptablesCategoriePrestationSeeder::class,
        ]);
    }
}
