<?php

namespace Asnec\Consultations\Database\Seeders;

use Illuminate\Database\Seeder;
use Asnec\Consultations\App\Models\ConclusionPatient;

class ConclusionPatientSeeder extends Seeder
{
    public function run()
    {
        ConclusionPatient::insert([
            [
                'name' => 'Guéri',
                'slug' => 'gueri',
                'tag' => 'success',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'En observation',
                'slug' => 'observation',
                'tag' => 'warning',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Décédé',
                'slug' => 'decede',
                'tag' => 'danger',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }
} 