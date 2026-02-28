<?php

namespace Asnec\Crm\Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseCrmSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            CrmParametreSeeder::class,
            CrmSeeder::class,
        ]);
    }
}
