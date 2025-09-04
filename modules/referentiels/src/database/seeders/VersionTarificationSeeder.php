<?php

namespace Asnec\Referentiels\database\seeders;

use Asnec\Referentiels\App\Models\VersionTarification;
use Illuminate\Database\Seeder;

class VersionTarificationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $versionTarifications = [
            [
                'version' => '2024.1',
                'date_debut' => '2024-01-01',
                'date_fin' => '2024-12-31'
            ],
            [
                'version' => '2024.2',
                'date_debut' => '2024-06-01',
                'date_fin' => null
            ],
            [
                'version' => '2025.1',
                'date_debut' => '2025-01-01',
                'date_fin' => null
            ]
        ];

        foreach ($versionTarifications as $data) {
            VersionTarification::create($data);
        }
    }
}
