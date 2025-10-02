<?php

namespace Asnec\Laboratoires\Database\Seeders;

use Asnec\Laboratoires\App\Models\Laboratoires;
use Illuminate\Database\Seeder;

class LaboratoiresSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Laboratoires::factory(10)->create();
    }
}
