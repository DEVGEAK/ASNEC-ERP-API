<?php

namespace Asnec\Courrier\Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Point d'entrée unique pour les seeders du module Courrier.
 * C'est ce seeder qui est appelé depuis DatabaseSeeder — jamais les seeders individuels.
 */
class CourrierSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            // Ajouter ici les seeders individuels du module
            // MonEntiteSeeder::class,
        ]);
    }
}