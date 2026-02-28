<?php

namespace Database\Seeders;

use Asnec\Referentiels\database\seeders\DatabaseReferentielSeeder;
use Asnec\Users\database\seeders\DatabaseUserSeeder;
use Asnec\Crm\Database\Seeders\DatabaseCrmSeeder;
use Asnec\Comptabilite\Database\Seeders\DatabaseComptabiliteSeeder;
use Asnec\SettingsErp\Database\Seeders\EmailConfigurationSeeder;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            // REFERENTIELS
            DatabaseReferentielSeeder::class,

            PersonneSeeder::class,

            // USERS
            DatabaseUserSeeder::class,

            // CRM
            DatabaseCrmSeeder::class,

            // COMPTABILITE
            DatabaseComptabiliteSeeder::class,

            // SETTINGS ERP
            EmailConfigurationSeeder::class,
        ]);
    }
}
