<?php

namespace Asnec\Consultations\Database\Seeders;

use Asnec\Consultations\App\Models\Consultations;
use Illuminate\Database\Seeder;

class ConsultationsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Consultations::factory(10)->create();
    }
}
