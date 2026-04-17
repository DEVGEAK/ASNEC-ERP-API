<?php

namespace Asnec\SettingsErp\Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSettingsErpSeeder extends Seeder
{
    public function run(): void
    {
        if (\Illuminate\Support\Facades\DB::connection()->getDatabaseName() === config('database.connections.master.database')) {
            return;
        }

        $this->call([
            EmailConfigurationSeeder::class,
        ]);
    }
}
