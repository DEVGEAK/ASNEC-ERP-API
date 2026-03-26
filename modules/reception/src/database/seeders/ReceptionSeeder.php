<?php

namespace Asnec\Reception\Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Point d'entrée unique pour les seeders du module Reception.
 * C'est ce seeder qui est appelé depuis DatabaseSeeder — jamais les seeders individuels.
 */
class ReceptionSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            // Ajouter ici les seeders individuels du module
            // MonEntiteSeeder::class,
        ]);
    }
}