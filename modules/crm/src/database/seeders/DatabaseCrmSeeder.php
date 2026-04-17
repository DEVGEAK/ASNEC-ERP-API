<?php

namespace Asnec\Crm\Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseCrmSeeder extends Seeder
{
    public function run(): void
    {
        if (\Illuminate\Support\Facades\DB::connection()->getDatabaseName() === config('database.connections.master.database')) {
            return;
        }

        $this->call([
            CrmParametreSeeder::class,
            CrmSeeder::class,
        ]);
    }
}
