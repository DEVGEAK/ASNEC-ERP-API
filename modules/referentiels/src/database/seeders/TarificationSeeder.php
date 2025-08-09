<?php

namespace Asnec\Referentiels\database\seeders;

use Asnec\Referentiels\App\Models\Tarification;
use Illuminate\Database\Seeder;

class TarificationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $tarifications = [
            ['price' => 5000],
            ['price' => 1200],
            ['price' => 8500],
            ['price' => 16500],
            ['price' => 16400],
            ['price' => 18200],
            ['price' => 16500],
        ];

        foreach ($tarifications as $data) {
            Tarification::create($data);
        }
    }
}
