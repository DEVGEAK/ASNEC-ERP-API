<?php

namespace Asnec\Crm\Database\Seeders;

use Asnec\Crm\App\Models\Crm;
use Illuminate\Database\Seeder;

class CrmSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Crm::factory(10)->create();
    }
}
