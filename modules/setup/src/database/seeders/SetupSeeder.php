<?php

namespace Asnec\Setup\Database\Seeders;

use Asnec\Setup\App\Models\Setup;
use Illuminate\Database\Seeder;

class SetupSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Setup::factory(10)->create();
    }
}
