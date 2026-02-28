<?php

namespace Asnec\Stocks\database\seeders;

use Illuminate\Database\Seeder;

class DatabaseStocksSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            CategoriePrestationSeeder::class,
            AssignComptesComptablesCategoriePrestationSeeder::class,
        ]);
    }
}
