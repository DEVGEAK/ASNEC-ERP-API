<?php

namespace Asnec\Comptabilite\Database\Seeders;

use Illuminate\Database\Seeder;
use Asnec\Comptabilite\App\Models\JournalComptable;
use Asnec\Comptabilite\App\Models\Entreprise;
use Asnec\Users\App\Models\User;

class JournalComptableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Vérifier s'il existe déjà des journaux comptables
        if (JournalComptable::count() > 0) {
            $this->command->info('Des journaux comptables existent déjà. Seeder ignoré.');
            return;
        }

        // Récupérer la première entreprise et le premier utilisateur
        $entreprise = Entreprise::first();
        $user = User::first();

        if (!$entreprise) {
            $this->command->warn('Aucune entreprise trouvée. Veuillez d\'abord exécuter le seeder Entreprise.');
            return;
        }

        if (!$user) {
            $this->command->warn('Aucun utilisateur trouvé.');
        }

        $journaux = [
            [
                'identifiant' => 'JRN000001',
                'entreprise_id' => $entreprise->id,
                'code' => 'VE',
                'libelle' => 'Journal des ventes',
                'type_journal' => 'vente',
                'prefixe_piece' => 'FA',
                'numero_piece_actuel' => 1,
                'format_numero' => '{CODE}-{YEAR}-{NUM:5}',
                'ordre_affichage' => 1,
                'couleur' => '#10b981',
                'icone' => 'heroicons:shopping-cart',
                'autoriser_saisie_manuelle' => false,
                'obliger_equilibre' => true,
                'obliger_piece_justificative' => true,
                'actif' => true,
                'cree_par' => $user ? $user->id : null,
            ],
            [
                'identifiant' => 'JRN000002',
                'entreprise_id' => $entreprise->id,
                'code' => 'AC',
                'libelle' => 'Journal des achats',
                'type_journal' => 'achat',
                'prefixe_piece' => 'FC',
                'numero_piece_actuel' => 1,
                'format_numero' => '{CODE}-{YEAR}-{NUM:5}',
                'ordre_affichage' => 2,
                'couleur' => '#ef4444',
                'icone' => 'heroicons:shopping-bag',
                'autoriser_saisie_manuelle' => false,
                'obliger_equilibre' => true,
                'obliger_piece_justificative' => true,
                'actif' => true,
                'cree_par' => $user ? $user->id : null,
            ],
            [
                'identifiant' => 'JRN000003',
                'entreprise_id' => $entreprise->id,
                'code' => 'BQ1',
                'libelle' => 'Banque Principale',
                'type_journal' => 'banque',
                'prefixe_piece' => 'BQ',
                'numero_piece_actuel' => 1,
                'format_numero' => '{CODE}-{YEAR}-{NUM:5}',
                'ordre_affichage' => 3,
                'couleur' => '#3b82f6',
                'icone' => 'heroicons:building-library',
                'autoriser_saisie_manuelle' => true,
                'obliger_equilibre' => true,
                'obliger_piece_justificative' => false,
                'actif' => true,
                'cree_par' => $user ? $user->id : null,
            ],
            [
                'identifiant' => 'JRN000004',
                'entreprise_id' => $entreprise->id,
                'code' => 'CA',
                'libelle' => 'Journal de caisse',
                'type_journal' => 'caisse',
                'prefixe_piece' => 'CA',
                'numero_piece_actuel' => 1,
                'format_numero' => '{CODE}-{YEAR}-{NUM:5}',
                'ordre_affichage' => 4,
                'couleur' => '#f59e0b',
                'icone' => 'heroicons:banknotes',
                'autoriser_saisie_manuelle' => true,
                'obliger_equilibre' => true,
                'obliger_piece_justificative' => false,
                'actif' => true,
                'cree_par' => $user ? $user->id : null,
            ],
            [
                'identifiant' => 'JRN000005',
                'entreprise_id' => $entreprise->id,
                'code' => 'OD',
                'libelle' => 'Opérations diverses',
                'type_journal' => 'operations_diverses',
                'prefixe_piece' => 'OD',
                'numero_piece_actuel' => 1,
                'format_numero' => '{CODE}-{YEAR}-{NUM:5}',
                'ordre_affichage' => 5,
                'couleur' => '#8b5cf6',
                'icone' => 'heroicons:document-text',
                'autoriser_saisie_manuelle' => true,
                'obliger_equilibre' => true,
                'obliger_piece_justificative' => false,
                'actif' => true,
                'cree_par' => $user ? $user->id : null,
            ],
            [
                'identifiant' => 'JRN000006',
                'entreprise_id' => $entreprise->id,
                'code' => 'AN',
                'libelle' => 'À-nouveaux',
                'type_journal' => 'a_nouveaux',
                'prefixe_piece' => 'AN',
                'numero_piece_actuel' => 1,
                'format_numero' => '{CODE}-{YEAR}-{NUM:5}',
                'ordre_affichage' => 6,
                'couleur' => '#06b6d4',
                'icone' => 'heroicons:arrow-path',
                'autoriser_saisie_manuelle' => false,
                'obliger_equilibre' => true,
                'obliger_piece_justificative' => false,
                'actif' => true,
                'cree_par' => $user ? $user->id : null,
            ],
        ];

        foreach ($journaux as $journal) {
            JournalComptable::create($journal);
        }

        $this->command->info('6 journaux comptables créés avec succès.');
    }
}

