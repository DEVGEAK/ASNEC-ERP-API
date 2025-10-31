<?php

namespace Asnec\Comptabilite\Database\Seeders;

use Illuminate\Database\Seeder;
use Asnec\Comptabilite\App\Models\ExerciceComptable;
use Asnec\Comptabilite\App\Models\Entreprise;
use Asnec\Comptabilite\App\Models\Devise;
use Asnec\Users\App\Models\User;
use Carbon\Carbon;

class ExerciceComptableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Vérifier s'il existe déjà des exercices comptables
        if (ExerciceComptable::count() > 0) {
            $this->command->info('Des exercices comptables existent déjà. Seeder ignoré.');
            return;
        }

        // Récupérer la première entreprise, la devise XAF et le premier utilisateur
        $entreprise = Entreprise::first();
        $devise = Devise::where('code', 'XAF')->first();
        $user = User::first();

        if (!$entreprise || !$devise) {
            $this->command->warn('Aucune entreprise ou devise XAF trouvée. Veuillez d\'abord exécuter les seeders Entreprise et Devise.');
            return;
        }

        if (!$user) {
            $this->command->warn('Aucun utilisateur trouvé. Les champs repris_par ne seront pas renseignés.');
        }

        // Exercice 2024 (clôturé, pas de reprise de soldes car premier exercice)
        $exercice2024 = ExerciceComptable::create([
            'entreprise_id' => $entreprise->id,
            'numero_exercice' => 2024,
            'code_exercice' => 'EX-2024',
            'libelle' => 'Exercice comptable 2024',
            'date_debut' => Carbon::create(2024, 1, 1),
            'date_fin' => Carbon::create(2024, 12, 31),
            'duree_mois' => 12,
            'devise_id' => $devise->id,
            'statut' => 'cloture',
            'est_exercice_courant' => false,
            'date_ouverture' => Carbon::create(2024, 1, 1),
            'ouvert_par' => $user ? $user->id : null,
            'date_cloture' => Carbon::create(2025, 1, 31),
            'cloture_par' => $user ? $user->id : null,
            'verrouille' => true,
            'date_verrouillage' => Carbon::create(2025, 1, 31),
        ]);

        // Exercice 2025 (exercice courant avec reprise des soldes de 2024)
        ExerciceComptable::create([
            'entreprise_id' => $entreprise->id,
            'numero_exercice' => 2025,
            'code_exercice' => 'EX-2025',
            'libelle' => 'Exercice comptable 2025',
            'date_debut' => Carbon::create(2025, 1, 1),
            'date_fin' => Carbon::create(2025, 12, 31),
            'duree_mois' => 12,
            'devise_id' => $devise->id,
            'statut' => 'ouvert',
            'est_exercice_courant' => true,
            'exercice_precedent_id' => $exercice2024->id,
            'date_reprise_soldes' => Carbon::create(2025, 1, 1, 9, 0), // Reprise le 01/01/2025 à 9h
            'repris_par' => $user ? $user->id : null,
            'date_ouverture' => Carbon::create(2025, 1, 1),
            'ouvert_par' => $user ? $user->id : null,
            'verrouille' => false,
        ]);

        $this->command->info('2 exercices comptables créés avec succès.');
    }
}

