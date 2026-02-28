<?php

namespace Asnec\SettingsErp\Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSettingsErpSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            EmailConfigurationSeeder::class,
        ]);
    }
}
