<?php

namespace Database\Seeders;

use Asnec\Referentiels\database\seeders\DatabaseReferentielSeeder;
use Asnec\Users\database\seeders\DatabaseUserSeeder;
use Asnec\Crm\Database\Seeders\DatabaseCrmSeeder;
use Asnec\Comptabilite\Database\Seeders\DatabaseComptabiliteSeeder;
use Asnec\Stocks\database\seeders\DatabaseStocksSeeder;
use Asnec\SettingsErp\Database\Seeders\DatabaseSettingsErpSeeder;
use Asnec\Projet\Database\Seeders\ProjetSeeder;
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

            // STOCKS
            DatabaseStocksSeeder::class,

            // SETTINGS ERP
            DatabaseSettingsErpSeeder::class,

            // PROJET
            ProjetSeeder::class,
        ]);
    }
}
