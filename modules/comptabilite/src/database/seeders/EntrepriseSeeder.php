<?php

namespace Asnec\Comptabilite\Database\Seeders;

use Illuminate\Database\Seeder;
use Asnec\Comptabilite\App\Models\Entreprise;
use Illuminate\Support\Facades\DB;

class EntrepriseSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Vérifier si des entreprises existent déjà
        if (Entreprise::count() > 0) {
            $this->command->info('Des entreprises existent déjà. Seeder ignoré.');
            return;
        }

        $this->command->info('Création de l\'entreprise...');

        $entreprise = [
            'identifiant' => 'ENT000001',
            'nom_commercial' => 'ASNEC-IT',
            'raison_sociale' => 'ASNEC Information Technology SARL',
            'numero_registre_commerce' => 'RCCM-YDE-2020-B-1234',
            'numero_identification_fiscale' => 'M012020123456Y',
            'numero_tva' => null,
            'capital_social' => 10000000,
            'devise' => 'XAF',
            'statut_juridique_id' => null,
            'debut_exercice_fiscal' => '01-01',
            'fin_exercice_fiscal' => '12-31',
            'duree_exercice_mois' => 12,
            'secteur_activite_id' => null,
            'regime_fiscal' => 'reel_normal',
            'assujetti_tva' => true,
            'actif' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ];

        DB::table('entreprises')->insert($entreprise);

        $this->command->info('✅ Entreprise créée avec succès !');
    }
}

